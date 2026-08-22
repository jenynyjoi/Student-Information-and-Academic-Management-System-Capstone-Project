<?php

namespace Tests\Feature;

use App\Models\AdmissionApplication;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Support\AdmissionEnroller;
use App\Support\SectioningPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The student registry and class sectioning — what an enrolled learner
 * actually becomes, and how the Registrar puts them into a class.
 */
class SectioningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // These tests work with two- and three-learner sections. The school's
        // real floor (20) has its own test below; here it would only obscure
        // what each case is actually about.
        config(['mmsc.sectioning.min_students' => 1]);
    }

    private function registrar(): User
    {
        return User::create([
            'name' => 'Ma. Rosario Cruz', 'email' => 'registrar@mmsc.edu.ph',
            'password' => 'password', 'role' => 'registrar', 'status' => 'Active',
        ]);
    }

    private function student(array $attributes = []): Student
    {
        static $n = 0;
        $n++;

        return Student::create(array_merge([
            'student_no' => '2026-'.str_pad((string) $n, 5, '0', STR_PAD_LEFT),
            'first_name' => 'Juan'.$n,
            'last_name' => 'Cruz',
            'gender' => $n % 2 ? 'Male' : 'Female',
            'academic_year' => '2026-2027',
            'grade_level' => 'Grade 11',
            'strand' => 'stem',
            'enrollment_status' => Student::OFFICIALLY_ENROLLED,
        ], $attributes));
    }

    private function section(array $attributes = []): Section
    {
        return Section::create(array_merge([
            'academic_year' => '2026-2027',
            'grade_level' => 'Grade 11',
            'strand' => 'stem',
            'name' => 'STEM A',
            'capacity' => 40,
        ], $attributes));
    }

    /* ---------------- enrollment creates the record ---------------- */

    public function test_confirming_enrollment_creates_the_student_record(): void
    {
        $application = AdmissionApplication::create([
            'google_id' => 'g-1', 'google_email' => 'p@gmail.com',
            'guardian_email' => 'p@gmail.com', 'guardian_name' => 'Marites Cruz',
            'first_name' => 'Juan', 'middle_name' => 'Dela', 'last_name' => 'Cruz',
            'grade_level' => 'shs', 'shs_track' => 'academic', 'shs_strand' => 'stem',
            'applicant_type' => 'new', 'gender' => 'Male', 'lrn' => '123456789012',
            'academic_year' => '2026-2027',
            'status' => AdmissionApplication::STATUS_SUBMITTED,
            'review_status' => AdmissionApplication::REVIEW_PAYMENT_CLEARED,
            'reference_code' => 'MMSC-2026-00001',
            'submitted_at' => now(),
        ]);

        AdmissionEnroller::enroll($application, Student::OFFICIALLY_ENROLLED);

        $student = Student::sole();

        $this->assertSame('Juan', $student->first_name);
        $this->assertSame('Grade 11', $student->grade_level, 'the entry grade is derived from the band');
        $this->assertSame('stem', $student->strand);
        $this->assertSame('123456789012', $student->lrn);
        $this->assertSame(Student::OFFICIALLY_ENROLLED, $student->enrollment_status);
        $this->assertStringStartsWith('2026-', $student->student_no);
        $this->assertNull($student->section_id, 'a new enrollee starts unassigned');
    }

    public function test_re_enrolling_updates_the_record_rather_than_issuing_a_second_number(): void
    {
        $application = AdmissionApplication::create([
            'google_id' => 'g-2', 'google_email' => 'p2@gmail.com', 'guardian_email' => 'p2@gmail.com',
            'first_name' => 'Ana', 'last_name' => 'Reyes', 'grade_level' => 'elem',
            'applicant_type' => 'new', 'academic_year' => '2026-2027',
            'status' => AdmissionApplication::STATUS_SUBMITTED,
            'review_status' => AdmissionApplication::REVIEW_PAYMENT_CLEARED,
            'reference_code' => 'MMSC-2026-00002', 'submitted_at' => now(),
        ]);

        AdmissionEnroller::enroll($application, Student::TEMPORARILY_ENROLLED);
        $first = Student::sole()->student_no;

        // Temporary becomes official once the outstanding document lands.
        AdmissionEnroller::enroll($application, Student::OFFICIALLY_ENROLLED);

        $this->assertSame(1, Student::count(), 'no second student record');
        $this->assertSame($first, Student::sole()->student_no, 'the student number is stable');
        $this->assertSame(Student::OFFICIALLY_ENROLLED, Student::sole()->enrollment_status);
    }

    /* ---------------- sectioning ---------------- */

    public function test_only_a_registrar_can_reach_the_sectioning_endpoints(): void
    {
        $section = $this->section();

        $this->postJson("/registrar/sectioning/sections/{$section->id}/assign")->assertStatus(401);

        $student = User::create([
            'name' => 'S', 'email' => 's@mmsc.edu.ph', 'password' => 'password',
            'role' => 'student', 'status' => 'Active',
        ]);

        $this->actingAs($student)
            ->postJson("/registrar/sectioning/sections/{$section->id}/assign")
            ->assertStatus(403);
    }

    public function test_an_enrolled_learner_appears_in_the_unassigned_pool(): void
    {
        $this->student(['first_name' => 'Bernadette']);

        // The board is fetched when the Sectioning tab is first opened rather
        // than seeded into the page, so this reads the endpoint the screen
        // itself calls.
        $pool = $this->actingAs($this->registrar())
            ->getJson('/registrar/sync/sectioning')
            ->assertOk()
            ->json('unassigned');

        $this->assertStringContainsString('Bernadette', implode(' | ', array_column($pool, 'name')));
    }

    public function test_a_learner_can_only_join_a_section_of_their_own_grade_and_strand(): void
    {
        $registrar = $this->registrar();
        $abm = $this->section(['name' => 'ABM A', 'strand' => 'abm']);
        $stemLearner = $this->student(['strand' => 'stem']);

        $this->actingAs($registrar)
            ->postJson("/registrar/sectioning/sections/{$abm->id}/assign", ['student_ids' => [$stemLearner->id]])
            ->assertStatus(422)
            ->assertJsonValidationErrors('student_ids');

        $this->assertNull($stemLearner->fresh()->section_id);
    }

    public function test_assignment_is_refused_when_it_would_exceed_capacity(): void
    {
        $registrar = $this->registrar();
        $section = $this->section(['capacity' => 1]);
        $a = $this->student();
        $b = $this->student();

        $this->actingAs($registrar)
            ->postJson("/registrar/sectioning/sections/{$section->id}/assign", ['student_ids' => [$a->id, $b->id]])
            ->assertStatus(422)
            ->assertJsonValidationErrors('student_ids');

        // Refused outright rather than half-applied.
        $this->assertSame(0, $section->students()->count());
    }

    public function test_assigning_and_unassigning_moves_a_learner_between_pools(): void
    {
        $registrar = $this->registrar();
        $section = $this->section();
        $student = $this->student();

        $this->actingAs($registrar)
            ->postJson("/registrar/sectioning/sections/{$section->id}/assign", ['student_ids' => [$student->id]])
            ->assertOk()
            ->assertJsonPath('sectioning.unassigned', []);

        $this->assertSame($section->id, $student->fresh()->section_id);

        $this->actingAs($registrar)
            ->postJson("/registrar/sectioning/students/{$student->id}/unassign")
            ->assertOk();

        $this->assertNull($student->fresh()->section_id);
    }

    public function test_finalizing_is_blocked_while_anyone_is_unassigned(): void
    {
        $registrar = $this->registrar();
        $section = $this->section();
        $assigned = $this->student();
        $this->student(); // left unassigned

        $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$section->id}/assign", [
            'student_ids' => [$assigned->id],
        ])->assertOk();

        $this->actingAs($registrar)
            ->postJson('/registrar/sectioning/finalize')
            ->assertStatus(422)
            ->assertJsonValidationErrors('sectioning');

        $this->assertFalse($section->fresh()->is_finalized);
    }

    public function test_finalizing_is_blocked_by_an_empty_section(): void
    {
        $registrar = $this->registrar();
        $filled = $this->section();
        $this->section(['name' => 'STEM B']); // empty
        $student = $this->student();

        $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$filled->id}/assign", [
            'student_ids' => [$student->id],
        ])->assertOk();

        $this->actingAs($registrar)
            ->postJson('/registrar/sectioning/finalize')
            ->assertStatus(422)
            ->assertJsonValidationErrors('sectioning');
    }

    public function test_finalizing_closes_sectioning_to_further_moves(): void
    {
        $registrar = $this->registrar();
        $section = $this->section();
        $student = $this->student();

        $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$section->id}/assign", [
            'student_ids' => [$student->id],
        ])->assertOk();

        $this->actingAs($registrar)
            ->postJson('/registrar/sectioning/finalize')
            ->assertOk()
            ->assertJsonPath('sectioning.finalized', true);

        // A finalized section is closed — moving now needs it reopened.
        $this->actingAs($registrar)
            ->postJson("/registrar/sectioning/students/{$student->id}/unassign")
            ->assertStatus(422)
            ->assertJsonValidationErrors('student');

        $this->actingAs($registrar)
            ->deleteJson("/registrar/sectioning/sections/{$section->id}")
            ->assertStatus(422);

        // Reopening needs a reason — it withdraws a roster families have read.
        $this->actingAs($registrar)
            ->postJson('/registrar/sectioning/reopen')
            ->assertStatus(422)
            ->assertJsonValidationErrors('reason');

        $this->actingAs($registrar)
            ->postJson('/registrar/sectioning/reopen', ['reason' => 'Two learners were placed in the wrong section'])
            ->assertOk()
            ->assertJsonPath('sectioning.finalized', false);

        $this->actingAs($registrar)
            ->postJson("/registrar/sectioning/students/{$student->id}/unassign")
            ->assertOk();
    }

    public function test_dissolving_a_section_returns_its_learners_rather_than_deleting_them(): void
    {
        $registrar = $this->registrar();
        $section = $this->section();
        $student = $this->student();

        $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$section->id}/assign", [
            'student_ids' => [$student->id],
        ])->assertOk();

        $this->actingAs($registrar)
            ->deleteJson("/registrar/sectioning/sections/{$section->id}")
            ->assertOk();

        $this->assertNull(Section::find($section->id));
        $this->assertNotNull($student->fresh(), 'the learner survives their section');
        $this->assertNull($student->fresh()->section_id);
    }

    public function test_deleting_a_section_says_how_many_learners_went_back_to_the_pool(): void
    {
        $registrar = $this->registrar();
        $section = $this->section();
        $ids = collect(range(1, 3))->map(fn () => $this->student()->id)->all();

        $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$section->id}/assign", [
            'student_ids' => $ids,
        ])->assertOk();

        // "Section deleted" alone leaves the Registrar to wonder where three
        // learners went. The confirmation and the result both name them.
        $this->actingAs($registrar)
            ->deleteJson("/registrar/sectioning/sections/{$section->id}")
            ->assertOk()
            ->assertJsonPath('message', fn (string $m) => str_contains($m, '3 learner(s) returned to the unassigned pool'));

        $this->assertSame(3, Student::whereIn('id', $ids)->whereNull('section_id')->count());
    }

    public function test_deleting_an_empty_section_does_not_claim_learners_were_moved(): void
    {
        $section = $this->section();

        $this->actingAs($this->registrar())
            ->deleteJson("/registrar/sectioning/sections/{$section->id}")
            ->assertOk()
            ->assertJsonPath('message', fn (string $m) => ! str_contains($m, 'unassigned pool'));
    }

    public function test_a_finalized_section_cannot_be_deleted_without_reopening(): void
    {
        $registrar = $this->registrar();
        $section = $this->section();
        $student = $this->student();

        $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$section->id}/assign", [
            'student_ids' => [$student->id],
        ])->assertOk();
        $this->actingAs($registrar)->postJson('/registrar/sectioning/finalize')->assertOk();

        // A finalized roster is an official document. Deleting one silently is
        // exactly what finalizing exists to prevent.
        $this->actingAs($registrar)
            ->deleteJson("/registrar/sectioning/sections/{$section->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors('section');

        $this->assertNotNull(Section::find($section->id));
    }

    public function test_auto_balance_evens_out_matching_sections_only(): void
    {
        $registrar = $this->registrar();
        $a = $this->section(['name' => 'STEM A']);
        $b = $this->section(['name' => 'STEM B']);
        $abm = $this->section(['name' => 'ABM A', 'strand' => 'abm']);

        // Four STEM learners all crammed into one section.
        $ids = collect(range(1, 4))->map(fn () => $this->student()->id)->all();
        $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$a->id}/assign", [
            'student_ids' => $ids,
        ])->assertOk();

        $abmLearner = $this->student(['strand' => 'abm']);
        $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$abm->id}/assign", [
            'student_ids' => [$abmLearner->id],
        ])->assertOk();

        $this->actingAs($registrar)->postJson('/registrar/sectioning/rebalance')->assertOk();

        $this->assertSame(2, $a->fresh()->students()->count());
        $this->assertSame(2, $b->fresh()->students()->count());
        // The ABM learner never crosses into a STEM section.
        $this->assertSame($abm->id, $abmLearner->fresh()->section_id);
    }

    public function test_capacity_cannot_be_cut_below_the_learners_already_placed(): void
    {
        // Relaxed so this stays a three-learner case. Under the real 20–30
        // bounds the rule can only bite above 20 learners, and the bound
        // itself has its own test — here it would only obscure the point.
        config(['mmsc.sectioning.capacity_min' => 1]);

        $registrar = $this->registrar();
        $section = $this->section(['capacity' => 40]);
        $ids = collect(range(1, 3))->map(fn () => $this->student()->id)->all();

        $this->actingAs($registrar)->postJson("/registrar/sectioning/sections/{$section->id}/assign", [
            'student_ids' => $ids,
        ])->assertOk();

        $this->actingAs($registrar)
            ->patchJson("/registrar/sectioning/sections/{$section->id}", ['capacity' => 2])
            ->assertStatus(422)
            ->assertJsonValidationErrors('capacity')
            ->assertJsonPath('errors.capacity.0', fn (string $m) => str_contains($m, 'currently assigned'));
    }

    public function test_a_duplicate_section_name_in_the_same_grade_is_refused(): void
    {
        $registrar = $this->registrar();
        $this->section(['name' => 'STEM A']);

        $this->actingAs($registrar)
            ->postJson('/registrar/sectioning/sections', [
                'name' => 'STEM A', 'grade_level' => 'Grade 11', 'strand' => 'stem', 'capacity' => 30,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }
    /* ------------------------------------------------------------------
     | Creating a section
     |------------------------------------------------------------------ */

    private ?User $registrarUser = null;

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function create(array $overrides = [])
    {
        // Memoized: the shared registrar() helper does a bare create(), and a
        // test that posts twice would otherwise trip the unique email.
        $this->registrarUser ??= $this->registrar();

        return $this->actingAs($this->registrarUser)->postJson('/registrar/sectioning/sections', array_merge([
            'grade_level' => 'Grade 8',
            'strand' => null,
            'name' => 'St. Matthew',
            'adviser_id' => null,
            'capacity' => 30,
        ], $overrides));
    }

    public function test_a_section_is_created_under_the_active_school_year_and_starts_empty(): void
    {
        $this->create()->assertOk();

        $section = Section::where('name', 'St. Matthew')->first();

        // The school year is never taken from the request — a section cannot be
        // filed under a year somebody mistyped.
        $this->assertSame(config('mmsc.academic_year'), $section->academic_year);
        $this->assertSame('Grade 8', $section->grade_level);
        $this->assertNull($section->strand);
        $this->assertSame(30, $section->capacity);
        $this->assertNull($section->adviser_id);
        $this->assertFalse((bool) $section->is_finalized);
        $this->assertSame(0, $section->students()->count());
        $this->assertSame('Grade 8 — St. Matthew', $section->displayName());
    }

    /**
     * Senior High runs several strands per grade, so the name alone doesn't
     * say which class a learner is actually in — the strand rides along in the
     * display name everywhere it's read. Below Senior High every section in a
     * grade shares the same (null) strand, so nothing is appended there.
     */
    public function test_the_display_name_carries_the_strand_at_senior_high_and_not_below_it(): void
    {
        $this->create(['grade_level' => 'Grade 11', 'strand' => 'STEM', 'name' => 'A'])->assertOk();
        $this->assertSame(
            'Grade 11 — A STEM',
            Section::where('grade_level', 'Grade 11')->where('name', 'A')->first()->displayName()
        );

        $this->create(['grade_level' => 'Grade 8', 'name' => 'Rose'])->assertOk();
        $this->assertSame(
            'Grade 8 — Rose',
            Section::where('grade_level', 'Grade 8')->where('name', 'Rose')->first()->displayName()
        );
    }

    /** A row written before strand codes existed still displays the acronym, not the raw slug. */
    public function test_the_display_name_normalises_a_legacy_lowercase_strand(): void
    {
        $section = $this->section(['grade_level' => 'Grade 12', 'strand' => 'ict', 'name' => 'B']);

        $this->assertSame('Grade 12 — B ICT', $section->displayName());
    }

    public function test_the_success_message_says_the_section_was_created(): void
    {
        $this->create()->assertOk()->assertJsonPath('message', 'Section created successfully.');
    }

    public function test_only_grade_1_to_12_may_be_chosen(): void
    {
        $this->create(['grade_level' => 'Kinder'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('grade_level');

        $this->create(['grade_level' => 'Grade 13'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('grade_level');

        $this->create(['grade_level' => 'Grade 1', 'name' => 'Sampaguita'])->assertOk();
    }

    public function test_senior_high_requires_a_strand(): void
    {
        $response = $this->create(['grade_level' => 'Grade 11', 'strand' => null, 'name' => 'A'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('strand');

        // The message names what the school actually offers rather than saying
        // "invalid" and leaving the Registrar to find the list.
        $this->assertStringContainsString('STEM', $response->json('errors.strand.0'));
    }

    public function test_a_strand_is_never_asked_for_or_kept_below_senior_high(): void
    {
        // A strand on a Grade 8 section would create a room no Grade 8 learner
        // could ever join, so it is dropped rather than stored.
        $this->create(['grade_level' => 'Grade 8', 'strand' => 'STEM'])->assertOk();

        $this->assertNull(Section::where('name', 'St. Matthew')->first()->strand);
    }

    public function test_a_strand_is_stored_as_its_acronym_whatever_was_sent(): void
    {
        $this->create([
            'grade_level' => 'Grade 11',
            'strand' => 'SCIENCE TECHNOLOGY ENGINEERING AND MATHEMATICS',
            'name' => 'A',
        ])->assertOk();

        // The record reads STEM. The longhand belongs to the DepEd register.
        $this->assertSame('STEM', Section::where('name', 'A')->first()->strand);
    }

    public function test_the_same_name_may_exist_under_two_different_strands(): void
    {
        $this->create(['grade_level' => 'Grade 11', 'strand' => 'STEM', 'name' => 'A'])->assertOk();

        // "Grade 11 — A" is a legitimate STEM section and a legitimate HUMSS
        // section. Refusing the second would force the school to invent a name.
        $this->create(['grade_level' => 'Grade 11', 'strand' => 'HUMSS', 'name' => 'A'])->assertOk();

        $this->assertSame(2, Section::where('name', 'A')->count());
    }

    public function test_a_duplicate_name_within_the_same_grade_and_strand_is_refused_case_insensitively(): void
    {
        $this->create(['grade_level' => 'Grade 11', 'strand' => 'STEM', 'name' => 'STEM A'])->assertOk();

        $this->create(['grade_level' => 'Grade 11', 'strand' => 'STEM', 'name' => 'stem a'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }

    public function test_the_capacity_limit_must_be_a_whole_number_between_twenty_and_thirty(): void
    {
        config(['mmsc.sectioning.min_students' => 20]);

        // Nothing outside MMSC's 20–30 class size, and nothing that isn't a
        // number at all. 19 and 31 are the interesting pair — they are the
        // plausible typos, not the absurd ones.
        foreach ([0, -5, 'thirty', 19, 31, 999] as $capacity) {
            $this->create(['capacity' => $capacity])
                ->assertStatus(422)
                ->assertJsonValidationErrors('capacity');
        }

        $this->assertSame(0, Section::count());

        $this->create(['capacity' => 20])->assertOk();
        $this->create(['capacity' => 30, 'name' => 'St. Luke'])->assertOk();
    }

    public function test_a_capacity_below_the_finalize_floor_says_that_is_why(): void
    {
        config(['mmsc.sectioning.min_students' => 20]);

        $response = $this->create(['capacity' => 15])->assertStatus(422);

        // A bare "must be at least 20" leaves the Registrar to wonder where
        // the number came from. The refusal names the rule behind it: a
        // section sized below the floor could never be finalized.
        $message = $response->json('errors.capacity.0');

        $this->assertStringContainsString('at least 20', $message);
        $this->assertStringContainsString('finalized', $message);
        $this->assertStringContainsString('20 learners', $message);
    }

    public function test_the_create_bounds_and_the_finalize_floor_are_the_same_number(): void
    {
        config(['mmsc.sectioning.min_students' => 20]);

        $form = SectioningPresenter::payload('2026-2027')['form'];

        // The two used to be configured independently, which allowed a
        // section to be created at a capacity it could never finalize at.
        // The floor is now derived from the finalize minimum on both sides.
        $this->assertSame(20, $form['capacity_min']);
        $this->assertSame((new Section(['capacity' => 30]))->minimumStudents(), $form['capacity_min']);

        $this->create(['capacity' => $form['capacity_min']])->assertOk();
        $this->create(['capacity' => $form['capacity_min'] - 1, 'name' => 'St. Luke'])->assertStatus(422);
    }

    public function test_an_adviser_is_optional_and_can_be_attached_when_given(): void
    {
        $this->create()->assertOk();
        $this->assertNull(Section::where('name', 'St. Matthew')->first()->adviser_id);

        $adviser = User::create([
            'name' => 'Elena Reyes', 'email' => 'adviser@mmsc.edu.ph',
            'password' => 'password', 'role' => 'adviser', 'status' => 'Active',
        ]);

        $this->create(['name' => 'St. Luke', 'adviser_id' => $adviser->id])->assertOk();
        $this->assertSame($adviser->id, Section::where('name', 'St. Luke')->first()->adviser_id);
    }

    public function test_the_form_payload_offers_exactly_what_the_endpoint_accepts(): void
    {
        // setUp() relaxes the floor so the smaller cases stay readable; this
        // one is about the real school policy, so put it back.
        config(['mmsc.sectioning.min_students' => 20]);

        $form = SectioningPresenter::payload('2026-2027')['form'];

        $this->assertSame('2026-2027', $form['academic_year']);
        $this->assertCount(12, $form['grade_levels']);
        $this->assertSame('Grade 1', $form['grade_levels'][0]);
        $this->assertNotContains('Kinder', $form['grade_levels']);
        $this->assertSame(['Grade 11', 'Grade 12'], $form['strand_grades']);
        $this->assertContains('STEM', collect($form['strands'])->pluck('code')->all());
        // MMSC class sizes are 20 to 30, and the floor is the finalize minimum
        // itself — the form must not offer a capacity that would make the
        // section impossible to finalize.
        $this->assertSame(20, $form['capacity_min']);
        $this->assertSame(30, $form['capacity_max']);
        $this->assertSame($form['capacity_min'], $form['min_students']);
        $this->assertGreaterThanOrEqual($form['capacity_min'], $form['capacity_default']);
        $this->assertLessThanOrEqual($form['capacity_max'], $form['capacity_default']);
    }

    /* ------------------------------------------------------------------
     | Why a learner cannot be placed
     |------------------------------------------------------------------ */

    public function test_a_wrong_grade_refusal_says_which_grade_each_side_is(): void
    {
        $section = $this->section(['grade_level' => 'Grade 11', 'strand' => 'STEM', 'name' => 'STEM A']);
        $learner = $this->student(['grade_level' => 'Grade 10', 'strand' => null]);

        $reason = $section->rejectionReason($learner);

        $this->assertStringContainsString('Grade 10', $reason);
        $this->assertStringContainsString('Grade 11 — STEM A', $reason);
        $this->assertStringContainsString('own grade', $reason);
    }

    public function test_a_wrong_strand_refusal_names_both_strands(): void
    {
        $section = $this->section(['strand' => 'HUMSS', 'name' => 'HUMSS A']);
        $learner = $this->student(['strand' => 'STEM']);

        $reason = $section->rejectionReason($learner);

        $this->assertStringContainsString('STEM', $reason);
        $this->assertStringContainsString('HUMSS', $reason);
    }

    public function test_a_full_section_says_it_is_full_and_by_how_much(): void
    {
        $section = $this->section(['capacity' => 1]);
        $this->student()->forceFill(['section_id' => $section->id])->save();

        $reason = $section->fresh()->rejectionReason($this->student());

        $this->assertStringContainsString('is full', $reason);
        $this->assertStringContainsString('1 of 1', $reason);
        $this->assertStringContainsString('capacity limit', $reason);
    }

    public function test_a_finalized_section_says_so_rather_than_failing_silently(): void
    {
        $section = $this->section(['is_finalized' => true, 'finalized_at' => now()]);

        $this->assertStringContainsString('finalized', $section->rejectionReason($this->student()));
    }

    public function test_a_legacy_slug_strand_still_matches_a_coded_section(): void
    {
        // Rows written before strand codes existed hold lowercase slugs.
        // Comparing the raw columns would refuse a correct placement.
        $section = $this->section(['strand' => 'STEM']);
        $learner = $this->student(['strand' => 'stem']);

        $this->assertTrue($section->accepts($learner));
        $this->assertNull($section->rejectionReason($learner));
    }

    public function test_the_assign_endpoint_reports_the_reason_rather_than_a_bare_refusal(): void
    {
        $section = $this->section(['strand' => 'HUMSS', 'name' => 'HUMSS A']);
        $learner = $this->student(['strand' => 'STEM']);

        $response = $this->actingAs($this->registrar())
            ->postJson('/registrar/sectioning/sections/'.$section->id.'/assign', [
                'student_ids' => [$learner->id],
            ])
            ->assertStatus(422);

        $this->assertStringContainsString('HUMSS', $response->json('errors.student_ids.0'));
    }

    public function test_a_batch_that_overfills_a_section_says_how_many_places_are_left(): void
    {
        $section = $this->section(['capacity' => 2]);

        $response = $this->actingAs($this->registrar())
            ->postJson('/registrar/sectioning/sections/'.$section->id.'/assign', [
                'student_ids' => [$this->student()->id, $this->student()->id, $this->student()->id],
            ])
            ->assertStatus(422);

        $this->assertStringContainsString('2 places left', $response->json('errors.student_ids.0'));
        $this->assertSame(0, $section->students()->count());
    }

    /* ------------------------------------------------------------------
     | The unassigned pool explains itself
     |------------------------------------------------------------------ */

    /** @return array<string, mixed> */
    private function placementFor(Student $student): array
    {
        return collect(SectioningPresenter::payload('2026-2027')['unassigned'])
            ->firstWhere('id', $student->id)['placement'];
    }

    public function test_a_learner_with_no_matching_section_is_told_none_exists(): void
    {
        $learner = $this->student(['grade_level' => 'Grade 9', 'strand' => null]);

        $placement = $this->placementFor($learner);

        $this->assertFalse($placement['can_place']);
        $this->assertSame(0, $placement['matching_sections']);
        $this->assertStringContainsString('No Grade 9 section exists yet', $placement['reason']);
    }

    public function test_a_learner_whose_only_sections_are_full_is_told_so_with_the_numbers(): void
    {
        $section = $this->section(['capacity' => 1, 'name' => 'STEM A']);
        $this->student()->forceFill(['section_id' => $section->id])->save();

        $placement = $this->placementFor($this->student());

        $this->assertFalse($placement['can_place']);
        $this->assertStringContainsString('is full', $placement['reason']);
        $this->assertStringContainsString('STEM A 1/1', $placement['reason']);
    }

    public function test_a_placeable_learner_carries_no_reason_and_lists_its_open_sections(): void
    {
        $section = $this->section();
        $learner = $this->student();

        $placement = $this->placementFor($learner);

        $this->assertTrue($placement['can_place']);
        $this->assertNull($placement['reason']);
        $this->assertSame([$section->id], $placement['section_ids']);
    }

    public function test_the_unassigned_pool_reports_the_strand_as_its_acronym(): void
    {
        $learner = $this->student(['strand' => 'stem']);

        $row = collect(SectioningPresenter::payload('2026-2027')['unassigned'])
            ->firstWhere('id', $learner->id);

        $this->assertSame('STEM', $row['strand']);
    }
}
