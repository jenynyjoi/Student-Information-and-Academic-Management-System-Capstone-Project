<?php

namespace Tests\Feature;

use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\AuditLog;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicRecord;
use App\Models\StudentClearance;
use App\Models\StudentReportCard;
use App\Models\StudentWithdrawal;
use App\Models\User;
use App\Support\AcademicTerm;
use App\Support\DocumentClearance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Class Adviser Portal.
 *
 * Three boundaries these tests exist to hold, because each is a place the
 * shorter implementation would be wrong:
 *
 *  - The adviser's sign-off is one office of seven, and it is the first thing
 *    in the app that writes `student_clearances`. Several tests check what that
 *    unlocks downstream rather than only that the row appears.
 *  - A sighting at orientation is not the Registrar's verification, and must
 *    never carry a learner to Officially Enrolled.
 *  - Temporary Enrollment is a document problem, never an academic lock.
 */
class AdviserPortalTest extends TestCase
{
    use RefreshDatabase;

    private function adviser(string $email = 'adviser@mmsc.edu.ph'): User
    {
        return User::create([
            'name' => 'Ma. Lourdes Ramos', 'email' => $email,
            'password' => 'password', 'role' => 'adviser', 'status' => 'Active',
        ]);
    }

    /**
     * Record a learner's term result.
     *
     * MMSC has no Subject Teacher role, so the general average is the figure of
     * record — reported by the subject teachers off-system and typed (or
     * imported) by the adviser. There is no learning-area layer to build it out
     * of, which is why this helper posts one number.
     *
     * `$failing` is kept for the deficiency cases: any non-zero value records a
     * below-passing average instead, since that is now what makes a learner
     * deficient.
     */
    private function encodeGrades(
        User $adviser,
        Student $learner,
        float $average = 90,
        ?string $term = null,
        int $failing = 0,
    ): void {
        $term ??= AcademicTerm::currentFor($learner->grade_level);

        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/grades", [
                'term' => $term,
                'general_average' => $failing > 0 ? 72 : $average,
            ])
            ->assertOk();
    }

    private function registrar(): User
    {
        return User::create([
            'name' => 'Ma. Rosario Cruz', 'email' => 'registrar@mmsc.edu.ph',
            'password' => 'password', 'role' => 'registrar', 'status' => 'Active',
        ]);
    }

    private function section(User $adviser, array $attributes = []): Section
    {
        static $n = 0;
        $n++;

        return Section::create(array_merge([
            'academic_year' => '2026-2027',
            'grade_level' => 'Grade 11',
            'strand' => 'stem',
            'name' => 'STEM '.chr(64 + $n),
            'adviser_id' => $adviser->id,
            'capacity' => 40,
            'is_finalized' => true,
            'finalized_at' => now(),
        ], $attributes));
    }

    private function learner(?Section $section = null, array $attributes = []): Student
    {
        static $n = 0;
        $n++;

        return Student::create(array_merge([
            'student_no' => '2026-'.str_pad((string) $n, 5, '0', STR_PAD_LEFT),
            'lrn' => '10733829'.str_pad((string) $n, 4, '0', STR_PAD_LEFT),
            'first_name' => 'Juan'.$n,
            'last_name' => 'Cruz',
            'gender' => $n % 2 ? 'Male' : 'Female',
            'academic_year' => '2026-2027',
            'grade_level' => $section?->grade_level ?? 'Grade 11',
            'strand' => $section?->strand ?? 'stem',
            'section_id' => $section?->id,
            'enrollment_status' => Student::OFFICIALLY_ENROLLED,
            'student_status' => Student::ACTIVE,
        ], $attributes));
    }

    /** Every configured checklist item ticked, through the real endpoint. */
    private function tickAll(User $adviser, Student $student): void
    {
        foreach (config('mmsc.adviser.clearance_checklist') as $item) {
            $this->actingAs($adviser)
                ->postJson("/adviser/learners/{$student->id}/clearance/checklist", [
                    'key' => $item['key'], 'value' => true,
                ])
                ->assertOk();
        }
    }

    /* ------------------------------------------------------------------
     | Access and scoping
     |----------------------------------------------------------------- */

    public function test_the_portal_is_closed_to_other_roles(): void
    {
        $this->actingAs($this->registrar())->get('/adviser')->assertForbidden();
    }

    public function test_the_roster_shows_only_this_advisers_own_learners(): void
    {
        $mine = $this->adviser();
        $theirs = $this->adviser('other@mmsc.edu.ph');

        $ours = $this->learner($this->section($mine));
        $notOurs = $this->learner($this->section($theirs, ['name' => 'STEM Z']));

        $portal = $this->actingAs($mine)->get('/adviser')->assertOk()->viewData('portal');
        $names = collect($portal['roster'])->pluck('name');

        $this->assertTrue($names->contains($ours->fullName()));
        $this->assertFalse($names->contains($notOurs->fullName()));
    }

    /**
     * A placement the Registrar is still moving must not reach a teacher: they
     * will act on it — mark it, seat it, tell a parent.
     */
    public function test_a_draft_section_never_reaches_the_adviser(): void
    {
        $adviser = $this->adviser();
        $draft = $this->section($adviser, ['is_finalized' => false, 'finalized_at' => null]);
        $learner = $this->learner($draft);

        $portal = $this->actingAs($adviser)->get('/adviser')->viewData('portal');

        $this->assertSame([], $portal['roster']);
        $this->assertSame([], $portal['sections']);

        // ...but the adviser is told why their portal is empty.
        $this->assertNotNull($portal['draft_notice']);
        $this->assertSame(1, $portal['draft_notice']['count']);

        // And no endpoint can reach the learner either.
        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/clearance/clear")
            ->assertNotFound();
    }

    public function test_an_adviser_cannot_reach_another_sections_learner(): void
    {
        $mine = $this->adviser();
        $this->section($mine);
        $theirs = $this->learner($this->section($this->adviser('other@mmsc.edu.ph'), ['name' => 'STEM Z']));

        $this->actingAs($mine)
            ->postJson("/adviser/learners/{$theirs->id}/academics/draft", ['eosy_result' => Student::EOSY_PROMOTED])
            ->assertNotFound();
    }

    public function test_sf1_exports_into_depeds_own_workbook(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $this->learner($section);

        $response = $this->actingAs($adviser)->get("/adviser/sections/{$section->id}/roster/sf1");

        $response->assertOk()->assertHeader('Content-Type', 'application/vnd.ms-excel');
        // A real workbook, not a generated lookalike — Sf1Exporter fills
        // DepEd's own .xls template, so the output carries its OLE signature.
        $this->assertNotEmpty($response->getContent());
        $this->assertStringStartsWith("\xD0\xCF\x11\xE0", $response->getContent());
    }

    /* ------------------------------------------------------------------
     | Clearance — the first real writer to student_clearances
     |----------------------------------------------------------------- */

    public function test_the_checklist_is_enforced_server_side_not_by_the_button(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        // A client that skipped the disabled button entirely.
        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/clearance/clear")
            ->assertStatus(422)
            ->assertJsonValidationErrors('checklist');

        $this->assertNull($learner->fresh()->clearanceFor('adviser')?->status === StudentClearance::CLEARED ? true : null);
    }

    public function test_a_partially_ticked_checklist_still_refuses(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));
        $first = config('mmsc.adviser.clearance_checklist')[0]['key'];

        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/clearance/checklist", ['key' => $first, 'value' => true])
            ->assertOk();

        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/clearance/clear")
            ->assertStatus(422);
    }

    public function test_a_complete_checklist_writes_the_advisers_sign_off(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->tickAll($adviser, $learner);

        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/clearance/clear")
            ->assertOk();

        $row = $learner->fresh()->load('clearances')->clearanceFor('adviser');

        $this->assertSame(StudentClearance::CLEARED, $row->status);
        $this->assertSame($adviser->id, $row->updated_by);
    }

    /** One office, not the whole clearance. */
    public function test_the_adviser_sign_off_alone_does_not_clear_the_learner(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->tickAll($adviser, $learner);
        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/clearance/clear")->assertOk();

        $this->assertFalse($learner->fresh()->load('clearances')->clearanceComplete());
    }

    /**
     * The point of building this: the document module's clearance gate had no
     * writer, so every gated request rested at Waiting forever.
     */
    public function test_the_sign_off_moves_a_gated_document_off_waiting(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        // SF9 CTC is gated on the Adviser and the Registrar.
        $before = DocumentClearance::evaluate($learner->load('clearances'), 'sf9_ctc');
        $this->assertSame(DocumentClearance::WAITING, $before['outcome']);
        $this->assertCount(2, $before['waiting']);

        $this->tickAll($adviser, $learner);
        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/clearance/clear")->assertOk();

        $after = DocumentClearance::evaluate($learner->fresh()->load('clearances'), 'sf9_ctc');

        // Still Waiting — the Registrar has not signed — but the adviser is no
        // longer one of the offices being waited on.
        $this->assertSame(DocumentClearance::WAITING, $after['outcome']);
        $this->assertCount(1, $after['waiting']);
        $this->assertSame('registrar', $after['waiting'][0]['key']);
    }

    public function test_reverting_a_sign_off_requires_a_reason(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->tickAll($adviser, $learner);
        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/clearance/clear")->assertOk();

        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/clearance/revert", ['reason' => 'no'])
            ->assertStatus(422)->assertJsonValidationErrors('reason');

        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/clearance/revert", ['reason' => 'Textbook not actually returned.'])
            ->assertOk();

        $this->assertSame(StudentClearance::UNCLEARED, $learner->fresh()->load('clearances')->clearanceFor('adviser')->status);
    }

    /**
     * Editing the evidence behind a sign-off already given would leave the row
     * saying Cleared with the reasoning changed under it.
     */
    public function test_the_checklist_cannot_be_edited_after_signing_off(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));
        $first = config('mmsc.adviser.clearance_checklist')[0]['key'];

        $this->tickAll($adviser, $learner);
        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/clearance/clear")->assertOk();

        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/clearance/checklist", ['key' => $first, 'value' => false])
            ->assertStatus(422)->assertJsonValidationErrors('checklist');
    }

    public function test_a_learner_with_a_pending_withdrawal_appears_as_an_exit_task(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        StudentWithdrawal::create([
            'student_id' => $learner->id,
            'reason' => 'Family relocation',
            'status' => StudentWithdrawal::PENDING,
            'effective_date' => now()->addWeek(),
            'submitted_at' => now(),
        ]);

        $portal = $this->actingAs($adviser)->get('/adviser')->viewData('portal');

        $this->assertCount(1, $portal['clearance']['exit']);
        $this->assertSame('Family relocation', $portal['clearance']['exit'][0]['reason']);
        // Not double-counted into the year-end sweep.
        $this->assertCount(0, $portal['clearance']['year_end']);
    }

    /* ------------------------------------------------------------------
     | End-of-year encoding
     |----------------------------------------------------------------- */

    public function test_temporary_enrollment_does_not_block_academic_encoding(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser), [
            'enrollment_status' => Student::TEMPORARILY_ENROLLED,
        ]);

        $this->encodeGrades($adviser, $learner, 91.25);

        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/academics/submit", [
                'eosy_result' => Student::EOSY_PROMOTED,
            ])
            ->assertOk();

        $this->assertSame(
            StudentReportCard::FOR_REVIEW,
            $learner->fresh()->load('reportCards')->reportCardFor()->status
        );
    }

    public function test_a_draft_saves_incomplete_but_submission_refuses(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/academics/draft", ['eosy_result' => Student::EOSY_PROMOTED])
            ->assertOk();

        $this->assertSame(StudentReportCard::DRAFT, $learner->fresh()->load('reportCards')->reportCardFor()->status);

        $response = $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/academics/submit", ['eosy_result' => Student::EOSY_PROMOTED])
            ->assertStatus(422)->assertJsonValidationErrors('card');

        // The average is the figure of record now, so that is what is asked
        // for — named against the cycle it belongs to.
        $this->assertStringContainsString('general average is required', $response->json('errors.card.0'));
    }

    /**
     * Nothing can read a deficiency off failing marks any more, so the adviser
     * has to name the learning areas — "Conditionally Promoted" with nothing
     * named tells the receiving school and the family nothing they can act on.
     */
    public function test_a_deficient_result_must_name_the_subjects(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->encodeGrades($adviser, $learner, 72);

        $response = $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/academics/submit", [
                'eosy_result' => Student::EOSY_CONDITIONALLY_PROMOTED,
                'remarks' => 'Promoted on remediation.',
            ])
            ->assertStatus(422)->assertJsonValidationErrors('card');

        $this->assertStringContainsString('needing intervention', $response->json('errors.card.0'));

        // Named, and it goes through.
        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/academics/submit", [
                'eosy_result' => Student::EOSY_CONDITIONALLY_PROMOTED,
                'back_subjects' => 'Mathematics, Science',
                'remarks' => 'Promoted on remediation.',
            ])
            ->assertOk();
    }

    /** Completer is only a real outcome where a learner finishes a level. */
    public function test_completer_is_refused_outside_an_exit_grade(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser, ['grade_level' => 'Grade 9', 'strand' => null]);
        $learner = $this->learner($section, ['grade_level' => 'Grade 9', 'strand' => null]);

        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/academics/draft", [
                'eosy_result' => Student::EOSY_COMPLETER,
            ])
            ->assertStatus(422)->assertJsonValidationErrors('eosy_result');
    }

    public function test_completer_is_offered_at_an_exit_grade(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser, ['grade_level' => 'Grade 12']);
        $learner = $this->learner($section, ['grade_level' => 'Grade 12']);

        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/academics/draft", [
                'eosy_result' => Student::EOSY_COMPLETER,
            ])
            ->assertOk();
    }

    /** The adviser proposes; the school's criteria decide. */
    public function test_honors_are_recomputed_from_config_not_taken_from_the_form(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->encodeGrades($adviser, $learner, 82);

        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/academics/draft", [
                'eosy_result' => Student::EOSY_PROMOTED,
                'honors' => 'with_highest_honors',
            ])
            ->assertOk();

        $card = $learner->fresh()->load('reportCards')->reportCardFor();

        // The average it is judged against came off the subject grades, not off
        // the request — which posted no average at all.
        $this->assertSame('82.00', (string) $card->general_average);
        $this->assertSame(StudentReportCard::HONORS_NOT_QUALIFIED, $card->honors_eligibility);
        $this->assertStringContainsString('82.00', $card->honors_note);
    }

    public function test_honors_are_closed_to_a_learner_carrying_a_deficiency(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->encodeGrades($adviser, $learner, 99, null, 1);

        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/academics/draft", [
                'eosy_result' => Student::EOSY_RETAINED,
                'honors' => 'with_highest_honors',
            ])
            ->assertOk();

        $this->assertSame(
            StudentReportCard::HONORS_NOT_QUALIFIED,
            $learner->fresh()->load('reportCards')->reportCardFor()->honors_eligibility
        );
    }

    /**
     * A near miss is referred, not refused: the honors policy weighs conduct
     * and attendance the system does not hold.
     */
    public function test_an_average_just_short_of_a_band_is_referred_for_review(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->encodeGrades($adviser, $learner, 89.8);

        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/academics/draft", [
                'eosy_result' => Student::EOSY_PROMOTED,
                'honors' => 'with_honors',
            ])
            ->assertOk();

        $this->assertSame(
            StudentReportCard::HONORS_FOR_REVIEW,
            $learner->fresh()->load('reportCards')->reportCardFor()->honors_eligibility
        );
    }

    public function test_a_submitted_card_can_no_longer_be_edited_by_the_adviser(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->encodeGrades($adviser, $learner, 90);

        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/academics/submit", [
            'eosy_result' => Student::EOSY_PROMOTED,
        ])->assertOk();

        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/academics/draft", ['eosy_result' => Student::EOSY_RETAINED])
            ->assertStatus(422)->assertJsonValidationErrors('card');
    }

    /* ------------------------------------------------------------------
     | Review, accept, publish
     |----------------------------------------------------------------- */

    private function submittedCard(User $adviser, Student $learner): StudentReportCard
    {
        $this->encodeGrades($adviser, $learner, 95.5);

        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/academics/submit", [
            'eosy_result' => Student::EOSY_PROMOTED,
            'honors' => 'with_high_honors',
        ])->assertOk();

        return $learner->fresh()->load('reportCards')->reportCardFor();
    }

    public function test_an_adviser_cannot_approve_their_own_submission(): void
    {
        $adviser = $this->adviser();
        $card = $this->submittedCard($adviser, $this->learner($this->section($adviser)));

        $this->actingAs($adviser)->postJson("/registrar/report-cards/{$card->id}/approve")->assertForbidden();
    }

    /**
     * Accepting is where the permanent record is written — not publishing.
     *
     * A Junior High section deliberately: Grade 10 finalizes once, at the end
     * of the school year, so the single card *is* the year's outcome. Senior
     * High's three-term case is a different rule and has its own tests below.
     */
    public function test_accepting_writes_the_permanent_record(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser, ['grade_level' => 'Grade 10', 'strand' => null]));
        $card = $this->submittedCard($adviser, $learner);

        $this->assertNull($learner->fresh()->eosy_status);

        $this->actingAs($this->registrar())
            ->postJson("/registrar/report-cards/{$card->id}/approve")
            ->assertOk();

        $learner->refresh();

        $this->assertSame(Student::EOSY_PROMOTED, $learner->eosy_status);
        $this->assertNotNull($learner->eosy_recorded_at);
        $this->assertSame(StudentReportCard::FINALIZED, $card->fresh()->status);

        $record = StudentAcademicRecord::where('student_id', $learner->id)
            ->where('school_year', '2026-2027')->first();

        $this->assertNotNull($record);
        $this->assertSame('95.50', (string) $record->average);
        $this->assertSame(StudentAcademicRecord::SOURCE_MMSC, $record->source);
    }

    public function test_publishing_is_a_separate_act_from_accepting(): void
    {
        $adviser = $this->adviser();
        $card = $this->submittedCard($adviser, $this->learner($this->section($adviser)));
        $registrar = $this->registrar();

        // Cannot publish before the result is accepted.
        $this->actingAs($registrar)->postJson("/registrar/report-cards/{$card->id}/publish")
            ->assertStatus(422)->assertJsonValidationErrors('card');

        $this->actingAs($registrar)->postJson("/registrar/report-cards/{$card->id}/approve")->assertOk();
        $this->actingAs($registrar)->postJson("/registrar/report-cards/{$card->id}/publish")->assertOk();

        $this->assertSame(StudentReportCard::PUBLISHED, $card->fresh()->status);
        $this->assertNotNull($card->fresh()->published_at);
    }

    /**
     * The window between accepting a result and releasing it is what lets a
     * school catch a mistake before anybody outside sees it.
     */
    public function test_a_family_sees_only_a_published_card(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));
        $card = $this->submittedCard($adviser, $learner);
        $registrar = $this->registrar();

        $this->assertNull($learner->fresh()->load('reportCards')->publishedReportCard());

        $this->actingAs($registrar)->postJson("/registrar/report-cards/{$card->id}/approve")->assertOk();
        $this->assertNull($learner->fresh()->load('reportCards')->publishedReportCard());

        $this->actingAs($registrar)->postJson("/registrar/report-cards/{$card->id}/publish")->assertOk();
        $this->assertNotNull($learner->fresh()->load('reportCards')->publishedReportCard());
    }

    public function test_returning_a_card_needs_a_reason_and_reopens_it(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));
        $card = $this->submittedCard($adviser, $learner);
        $registrar = $this->registrar();

        $this->actingAs($registrar)
            ->postJson("/registrar/report-cards/{$card->id}/return", ['reason' => 'wrong'])
            ->assertStatus(422)->assertJsonValidationErrors('reason');

        $this->actingAs($registrar)
            ->postJson("/registrar/report-cards/{$card->id}/return", [
                'reason' => 'The general average does not match the fourth quarter sheet.',
            ])
            ->assertOk();

        $this->assertSame(StudentReportCard::DRAFT, $card->fresh()->status);

        // Editable again — that is the difference between returning and rejecting.
        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/academics/draft", ['general_average' => 93])
            ->assertOk();
    }

    public function test_an_accepted_card_cannot_be_accepted_twice(): void
    {
        $adviser = $this->adviser();
        $card = $this->submittedCard($adviser, $this->learner($this->section($adviser)));
        $registrar = $this->registrar();

        $this->actingAs($registrar)->postJson("/registrar/report-cards/{$card->id}/approve")->assertOk();
        $this->actingAs($registrar)->postJson("/registrar/report-cards/{$card->id}/approve")->assertStatus(422);
    }

    /* ------------------------------------------------------------------
     | The sighting boundary
     |----------------------------------------------------------------- */

    private function withReportCardDocument(Student $learner): AdmissionDocument
    {
        $application = AdmissionApplication::create([
            'google_id' => 'g-'.$learner->id,
            'google_email' => 'fam'.$learner->id.'@gmail.com',
            'academic_year' => '2026-2027',
            'status' => 'submitted',
        ]);

        $learner->forceFill(['admission_application_id' => $application->id])->save();

        // No `label` column — a document's display name is derived from
        // AdmissionApplication::DOCUMENT_DEFS (the SF9's varies with the grade
        // being entered), which is why the presenter resolves it rather than
        // reading it off the row.
        return AdmissionDocument::create([
            'admission_application_id' => $application->id,
            'doc_key' => 'sf9',
            'status' => AdmissionDocument::TO_FOLLOW_APPROVED,
            'to_follow' => true,
            'to_follow_deadline' => now()->addMonth(),
        ]);
    }

    /**
     * The whole reason the sighting is stored in its own columns: writing
     * `verified_original` here would let a classroom act carry a learner to
     * Officially Enrolled without the Registrar ever handling the document.
     */
    public function test_a_sighting_is_not_a_verification_and_never_enrolls_anybody(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser), [
            'enrollment_status' => Student::TEMPORARILY_ENROLLED,
        ]);
        $document = $this->withReportCardDocument($learner);

        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/sighting", [
                'kind' => AdmissionDocument::PRESENTED_ORIGINAL,
                'is_original' => true, 'is_signed' => true, 'is_eligible' => true,
                'note' => 'Sighted at orientation.',
            ])
            ->assertOk();

        $document->refresh();
        $learner->refresh();

        $this->assertNotNull($document->adviser_presented_at);
        $this->assertSame($adviser->id, $document->adviser_presented_by);

        // The Registrar's own columns are untouched.
        $this->assertFalse($document->isVerified());
        $this->assertNull($document->verified_at);
        $this->assertSame(AdmissionDocument::TO_FOLLOW_APPROVED, $document->status);

        // And the learner has not moved.
        $this->assertSame(Student::TEMPORARILY_ENROLLED, $learner->enrollment_status);
        $this->assertFalse($learner->load('application.documents')->canBeMadeOfficial());
    }

    public function test_recording_an_original_requires_all_three_physical_checks(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));
        $this->withReportCardDocument($learner);

        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/sighting", [
                'kind' => AdmissionDocument::PRESENTED_ORIGINAL,
                'is_original' => true, 'is_signed' => true, 'is_eligible' => false,
            ])
            ->assertStatus(422)->assertJsonValidationErrors('sighting');
    }

    public function test_a_photocopy_can_be_recorded_without_the_original_checks(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));
        $document = $this->withReportCardDocument($learner);

        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/sighting", [
                'kind' => AdmissionDocument::PRESENTED_PHOTOCOPY,
            ])
            ->assertOk();

        $this->assertSame(
            AdmissionDocument::PRESENTED_PHOTOCOPY,
            $document->fresh()->adviser_presented_kind
        );
    }

    public function test_a_sighting_cannot_be_withdrawn_once_the_registrar_has_verified(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));
        $document = $this->withReportCardDocument($learner);

        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/sighting", [
            'kind' => AdmissionDocument::PRESENTED_PHOTOCOPY,
        ])->assertOk();

        $document->forceFill([
            'status' => AdmissionDocument::VERIFIED_ORIGINAL,
            'verified_at' => now(),
        ])->save();

        $this->actingAs($adviser)
            ->deleteJson("/adviser/learners/{$learner->id}/sighting")
            ->assertStatus(422)->assertJsonValidationErrors('sighting');
    }

    /* ------------------------------------------------------------------
     | Dashboard
     |----------------------------------------------------------------- */

    /**
     * The spec is explicit that Temporary Enrollment must not be described as
     * "awaiting SF10" — it is one possible cause among several.
     */
    public function test_the_temporary_tile_names_the_real_outstanding_requirement(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser), [
            'enrollment_status' => Student::TEMPORARILY_ENROLLED,
        ]);
        $this->withReportCardDocument($learner);

        $portal = $this->actingAs($adviser)->get('/adviser')->viewData('portal');
        $row = collect($portal['roster'])->firstWhere('id', $learner->id);

        $this->assertSame(1, $portal['stats']['temporary']);
        // Named, not "awaiting SF10" — the spec is explicit about this.
        $this->assertSame('SF9 / Report Card', $row['outstanding_summary']);
        $this->assertStringNotContainsString('SF10', $row['outstanding_summary']);
    }

    public function test_the_compliance_card_is_hidden_when_no_deadline_is_configured(): void
    {
        config(['mmsc.adviser.compliance_deadline' => null]);

        $adviser = $this->adviser();
        $this->learner($this->section($adviser));

        $this->assertNull($this->actingAs($adviser)->get('/adviser')->viewData('portal')['compliance']);
    }

    public function test_a_configured_deadline_in_the_past_reads_as_overdue(): void
    {
        config(['mmsc.adviser.compliance_deadline' => now()->subDays(3)->toDateString()]);

        $adviser = $this->adviser();
        $this->learner($this->section($adviser));

        $compliance = $this->actingAs($adviser)->get('/adviser')->viewData('portal')['compliance'];

        $this->assertTrue($compliance['overdue']);
        $this->assertStringContainsString('OVERDUE', $compliance['message']);
        // Never claims a DepEd violation — this system cannot determine that.
        $this->assertStringNotContainsStringIgnoringCase('violation', $compliance['message']);
    }

    public function test_encoding_progress_counts_submitted_cards_not_drafts(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser, ['grade_level' => 'Grade 10', 'strand' => null]);
        $a = $this->learner($section);
        $this->learner($section);

        $this->encodeGrades($adviser, $a, 90);

        $this->actingAs($adviser)->postJson("/adviser/learners/{$a->id}/academics/draft", [
            'eosy_result' => Student::EOSY_PROMOTED,
        ])->assertOk();

        $stats = $this->actingAs($adviser)->get('/adviser')->viewData('portal')['stats'];
        $this->assertSame(0, $stats['encoded']);

        $this->actingAs($adviser)->postJson("/adviser/learners/{$a->id}/academics/submit", [
            'eosy_result' => Student::EOSY_PROMOTED,
        ])->assertOk();

        $stats = $this->actingAs($adviser)->get('/adviser')->viewData('portal')['stats'];
        $this->assertSame(1, $stats['encoded']);
        $this->assertSame(50, $stats['encoding_percent']);
    }

    /* ------------------------------------------------------------------
     | Final grades per cycle — never quarters
     |----------------------------------------------------------------- */

    /**
     * MMSC does not encode grades by quarter. The adviser encodes final grades
     * once per cycle: the school year for Elementary and Junior High, the
     * term for Senior High — three of them a school year.
     */
    public function test_a_junior_high_class_has_one_encoding_cycle(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser, ['grade_level' => 'Grade 9', 'strand' => null]);
        $this->learner($section);

        $payload = $this->actingAs($adviser)->get('/adviser')->viewData('portal');
        $row = collect($payload['sections'])->firstWhere('level', 'Grade 9');

        $this->assertFalse($row['term_based']);
        $this->assertCount(1, $row['terms']);
        $this->assertSame('School Year', $row['terms'][0]['label']);
    }

    public function test_a_senior_high_class_encodes_three_terms(): void
    {
        config(['mmsc.academic_terms.current_term' => AcademicTerm::TERM_1]);

        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser)); // Grade 11 STEM

        // Each term is graded on its own set of learning areas, so each carries
        // its own average — three encoding rounds, not one repeated.
        foreach ([[AcademicTerm::TERM_1, 92], [AcademicTerm::TERM_2, 94], [AcademicTerm::TERM_3, 95]] as [$term, $average]) {
            $this->encodeGrades($adviser, $learner, $average, $term);

            $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/academics/submit", [
                'term' => $term,
                'eosy_result' => Student::EOSY_PROMOTED,
            ])->assertOk();
        }

        // Three separate final records for one school year — the old unique key
        // on (student, year) could only have held one of them.
        $cards = $learner->fresh()->load('reportCards')->reportCardsForYear();

        $this->assertCount(3, $cards);
        $this->assertSame('92.00', (string) $cards[0]->general_average);
        $this->assertSame('94.00', (string) $cards[1]->general_average);
        $this->assertSame('95.00', (string) $cards[2]->general_average);
        $this->assertSame(AcademicTerm::TERM_1, $cards[0]->term);
        $this->assertSame(AcademicTerm::TERM_3, $cards[2]->term);
    }

    public function test_a_senior_high_learner_counts_as_encoded_only_once_all_three_terms_are_in(): void
    {
        config(['mmsc.academic_terms.current_term' => AcademicTerm::TERM_1]);

        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $submit = function (string $term, float $average) use ($adviser, $learner) {
            $this->encodeGrades($adviser, $learner, $average, $term);

            $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/academics/submit", [
                'term' => $term,
                'eosy_result' => Student::EOSY_PROMOTED,
            ])->assertOk();
        };

        $submit(AcademicTerm::TERM_1, 92);

        // One term of three is not an encoded learner.
        $this->assertSame(0, $this->actingAs($adviser)->get('/adviser')->viewData('portal')['stats']['encoded']);

        $submit(AcademicTerm::TERM_2, 94);

        // Nor are two.
        $this->assertSame(0, $this->actingAs($adviser)->get('/adviser')->viewData('portal')['stats']['encoded']);

        $submit(AcademicTerm::TERM_3, 95);

        $this->assertSame(1, $this->actingAs($adviser)->get('/adviser')->viewData('portal')['stats']['encoded']);
    }

    public function test_a_term_is_refused_for_a_grade_that_has_none(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser, ['grade_level' => 'Grade 8', 'strand' => null]));

        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/academics/draft", [
                'term' => AcademicTerm::TERM_1,
                'eosy_result' => Student::EOSY_PROMOTED,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('term');
    }

    public function test_the_roster_names_the_learners_cycle_and_never_a_quarter(): void
    {
        $adviser = $this->adviser();
        $senior = $this->learner($this->section($adviser));

        $payload = $this->actingAs($adviser)->get('/adviser')->viewData('portal');
        $row = collect($payload['roster'])->firstWhere('id', $senior->id);

        $this->assertTrue($row['cycle']['term_based']);
        $this->assertStringContainsString('Term', $row['cycle']['cycle_label']);
        $this->assertStringNotContainsStringIgnoringCase('quarter', $row['cycle']['cycle_label']);
        $this->assertArrayHasKey(AcademicTerm::TERM_1, $row['report_cards']);
        $this->assertArrayHasKey(AcademicTerm::TERM_2, $row['report_cards']);
        $this->assertArrayHasKey(AcademicTerm::TERM_3, $row['report_cards']);
    }

    /* ==================================================================
     | The year-end sweep — "clear eligible", never "clear all"
     |================================================================== */

    /** A submitted result for the learner's live cycle, which the sweep wants. */
    private function submittedResult(Student $student): StudentReportCard
    {
        return StudentReportCard::create([
            'student_id' => $student->id,
            'academic_year' => $student->academic_year,
            'term' => AcademicTerm::currentFor($student->grade_level),
            'general_average' => 88,
            'eosy_result' => Student::EOSY_PROMOTED,
            'status' => StudentReportCard::FOR_REVIEW,
        ]);
    }

    /** @return array<string, mixed> */
    private function attestAll(): array
    {
        return collect(config('mmsc.adviser.clearance_checklist'))
            ->mapWithKeys(fn (array $i) => [$i['key'] => true])
            ->all();
    }

    private function sweep(User $adviser, Section $section, array $body = [])
    {
        return $this->actingAs($adviser)
            ->postJson("/adviser/sections/{$section->id}/clearance/batch", array_merge([
                'checklist' => $this->attestAll(),
            ], $body));
    }

    public function test_the_sweep_clears_every_eligible_learner_in_one_act(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);

        $learners = collect(range(1, 3))->map(function () use ($section) {
            $s = $this->learner($section);
            $this->submittedResult($s);

            return $s;
        });

        $this->sweep($adviser, $section)->assertOk();

        foreach ($learners as $learner) {
            $this->assertSame(
                StudentClearance::CLEARED,
                $learner->fresh()->clearanceFor('adviser')?->status,
            );
        }
    }

    /** The attestation is stored per learner, exactly as the individual sign-off stores it. */
    public function test_the_attestation_is_recorded_against_every_learner_cleared(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $learner = $this->learner($section);
        $this->submittedResult($learner);

        $this->sweep($adviser, $section, ['remarks' => 'Class 11-A cleared at year end'])->assertOk();

        $row = $learner->fresh()->clearanceFor('adviser');

        $this->assertSame('Class 11-A cleared at year end', $row->reason);
        foreach (config('mmsc.adviser.clearance_checklist') as $item) {
            $this->assertTrue($row->checklist[$item['key']] ?? false);
        }
    }

    /** The client cannot assert its own completeness by sending a shorter list. */
    public function test_the_sweep_is_refused_until_every_checklist_item_is_attested(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $learner = $this->learner($section);
        $this->submittedResult($learner);

        $partial = $this->attestAll();
        array_pop($partial);

        $this->sweep($adviser, $section, ['checklist' => $partial])
            ->assertStatus(422)
            ->assertJsonValidationErrors('checklist');

        $this->assertNull($learner->fresh()->clearanceFor('adviser'));
    }

    public function test_a_learner_with_no_submitted_result_is_held_back_and_named(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);

        $ready = $this->learner($section);
        $this->submittedResult($ready);

        $notReady = $this->learner($section);

        $response = $this->sweep($adviser, $section)->assertOk();

        $this->assertSame(StudentClearance::CLEARED, $ready->fresh()->clearanceFor('adviser')?->status);
        $this->assertNull($notReady->fresh()->clearanceFor('adviser'));

        $skipped = collect($response->json('skipped'));
        $this->assertCount(1, $skipped);
        $this->assertSame('no_result', $skipped->first()['held']);
        $this->assertStringContainsString('No submitted result', $skipped->first()['reason']);
    }

    /** A draft is the adviser still working — not a submission. */
    public function test_a_draft_result_does_not_count_as_submitted(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $learner = $this->learner($section);

        StudentReportCard::create([
            'student_id' => $learner->id,
            'academic_year' => $learner->academic_year,
            'term' => AcademicTerm::currentFor($learner->grade_level),
            'general_average' => 88,
            'status' => StudentReportCard::DRAFT,
        ]);

        $this->sweep($adviser, $section)->assertOk();

        $this->assertNull($learner->fresh()->clearanceFor('adviser'));
    }

    public function test_a_learner_mid_withdrawal_is_left_to_the_exit_tab(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $leaver = $this->learner($section);
        $this->submittedResult($leaver);

        StudentWithdrawal::create([
            'student_id' => $leaver->id,
            'effective_date' => now()->addWeek(),
            'reason' => 'Family relocation',
            'status' => StudentWithdrawal::PENDING,
            'outcome_status' => Student::WITHDRAWN,
            'previous_student_status' => Student::ACTIVE,
            'submitted_at' => now(),
        ]);

        $response = $this->sweep($adviser, $section)->assertOk();

        $this->assertNull($leaver->fresh()->clearanceFor('adviser'));
        $this->assertSame('exit_case', collect($response->json('skipped'))->first()['held']);
    }

    /** A hold somebody placed deliberately is not lifted by a sweep. */
    public function test_a_deliberate_hold_survives_the_sweep(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $held = $this->learner($section);
        $this->submittedResult($held);

        StudentClearance::create([
            'student_id' => $held->id,
            'academic_year' => $held->academic_year,
            'department' => 'adviser',
            'status' => StudentClearance::UNCLEARED,
            'reason' => 'Library book still with this learner',
        ]);

        $response = $this->sweep($adviser, $section)->assertOk();

        $this->assertSame(StudentClearance::UNCLEARED, $held->fresh()->clearanceFor('adviser')?->status);

        $skipped = collect($response->json('skipped'))->first();
        $this->assertSame('on_hold', $skipped['held']);
        $this->assertStringContainsString('Library book', $skipped['reason']);
    }

    /**
     * Promotion and clearance answer different questions, and neither gates the
     * other. A Retained learner clears exactly as readily as a Promoted one.
     */
    public function test_a_retained_learner_is_as_clearable_as_a_promoted_one(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);

        $retained = $this->learner($section);
        StudentReportCard::create([
            'student_id' => $retained->id,
            'academic_year' => $retained->academic_year,
            'term' => AcademicTerm::currentFor($retained->grade_level),
            'general_average' => 68,
            'eosy_result' => Student::EOSY_RETAINED,
            'status' => StudentReportCard::FOR_REVIEW,
        ]);

        $this->sweep($adviser, $section)->assertOk();

        $this->assertSame(StudentClearance::CLEARED, $retained->fresh()->clearanceFor('adviser')?->status);
    }

    /** The sweep writes one office's row, never the whole clearance. */
    public function test_the_sweep_writes_only_the_adviser_department(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $learner = $this->learner($section);
        $this->submittedResult($learner);

        $this->sweep($adviser, $section)->assertOk();

        $rows = StudentClearance::where('student_id', $learner->id)->get();

        $this->assertCount(1, $rows);
        $this->assertSame('adviser', $rows->first()->department);
        $this->assertFalse($learner->fresh()->clearanceComplete(), 'one office of seven is not the whole clearance');
    }

    /** Eligibility is re-derived as it writes, not trusted from the screen. */
    public function test_eligibility_is_re_derived_at_the_moment_of_writing(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $learner = $this->learner($section);
        $this->submittedResult($learner);

        // The screen was rendered while they were eligible...
        $payload = $this->actingAs($adviser)->get('/adviser')->viewData('portal');
        $this->assertSame(1, collect($payload['clearance']['sweep']['eligible'])->count());

        // ...and a withdrawal is filed before the adviser presses the button.
        StudentWithdrawal::create([
            'student_id' => $learner->id,
            'effective_date' => now()->addWeek(),
            'reason' => 'Family relocation',
            'status' => StudentWithdrawal::PENDING,
            'outcome_status' => Student::WITHDRAWN,
            'previous_student_status' => Student::ACTIVE,
            'submitted_at' => now(),
        ]);

        $this->sweep($adviser, $section)->assertOk();

        $this->assertNull($learner->fresh()->clearanceFor('adviser'), 'the stale eligibility was not trusted');
    }

    public function test_another_advisers_section_cannot_be_swept(): void
    {
        $mine = $this->adviser();
        $theirs = $this->adviser('other@mmsc.edu.ph');
        $theirSection = $this->section($theirs);
        $learner = $this->learner($theirSection);
        $this->submittedResult($learner);

        $this->actingAs($mine)
            ->postJson("/adviser/sections/{$theirSection->id}/clearance/batch", [
                'checklist' => $this->attestAll(),
            ])
            ->assertNotFound();

        $this->assertNull($learner->fresh()->clearanceFor('adviser'));
    }

    public function test_the_sweep_reports_when_nobody_was_eligible(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $this->learner($section); // no result submitted

        $response = $this->sweep($adviser, $section)->assertOk();

        $this->assertStringContainsString('Nobody was eligible', $response->json('message'));
    }

    /** The requirement is a school policy switch, not a hard rule. */
    public function test_the_result_requirement_can_be_switched_off(): void
    {
        config(['mmsc.adviser.year_end_requires_result' => false]);

        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $learner = $this->learner($section);

        $this->sweep($adviser, $section)->assertOk();

        $this->assertSame(StudentClearance::CLEARED, $learner->fresh()->clearanceFor('adviser')?->status);
    }

    /** Each learner keeps their own audit line — the sweep is not one anonymous act. */
    public function test_every_learner_swept_keeps_their_own_audit_entry(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $learner = $this->learner($section);
        $this->submittedResult($learner);

        $this->sweep($adviser, $section)->assertOk();

        $this->assertTrue(
            AuditLog::query()
                ->where('subject', 'like', $learner->student_no.'%')
                ->where('action', 'like', '%year-end sweep%')
                ->exists(),
        );

        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'like', 'Year-end adviser clearance swept%')
                ->exists(),
        );
    }
}
