<?php

namespace Tests\Feature;

use App\Mail\AdminSystemNotification;
use App\Mail\PasswordChangedNotification;
use App\Models\DataCorrectionRequest;
use App\Models\Section;
use App\Models\SectionTransferRequest;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The Student and Parent portals — what a family can see, what they can ask
 * for, and the two things they can never do directly.
 *
 * The whole design rests on one rule: a family never writes to the learner
 * record. They raise a request with evidence, and the Registrar decides. These
 * tests are mostly about that boundary holding when the request body says
 * otherwise.
 */
class FamilyPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake('local');

        config(['mmsc.sectioning.min_students' => 1]);
    }

    private function registrar(): User
    {
        return User::create([
            'name' => 'Ma. Rosario Cruz', 'email' => 'registrar@mmsc.edu.ph',
            'password' => 'password', 'role' => 'registrar', 'status' => 'Active',
        ]);
    }

    private function studentUser(string $email = 'learner@student.mmsc.edu.ph'): User
    {
        return User::create([
            'name' => 'Juan Cruz', 'email' => $email,
            'password' => 'password', 'role' => 'student', 'status' => 'Active',
        ]);
    }

    private function parentUser(string $email = 'guardian@gmail.com'): User
    {
        return User::create([
            'name' => 'Aileen Cruz', 'email' => $email,
            'password' => 'password', 'role' => 'parent', 'status' => 'Active',
        ]);
    }

    private function student(array $attributes = []): Student
    {
        static $n = 0;
        $n++;

        return Student::create(array_merge([
            'student_no' => '2026-'.str_pad((string) $n, 5, '0', STR_PAD_LEFT),
            'first_name' => 'Juan',
            'middle_name' => 'Santos',
            'last_name' => 'Cruz',
            'lrn' => '13621809'.str_pad((string) $n, 4, '0', STR_PAD_LEFT),
            'date_of_birth' => '2012-09-09',
            'gender' => 'Male',
            'academic_year' => '2026-2027',
            'grade_level' => 'Grade 8',
            'enrollment_status' => Student::OFFICIALLY_ENROLLED,
            'student_status' => Student::ACTIVE,
        ], $attributes));
    }

    private function section(array $attributes = []): Section
    {
        static $s = 0;
        $s++;

        return Section::create(array_merge([
            'academic_year' => '2026-2027',
            'grade_level' => 'Grade 8',
            'name' => 'Section '.$s,
            'capacity' => 40,
            'is_finalized' => true,
        ], $attributes));
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->create('psa-birth-certificate.pdf', 200, 'application/pdf');
    }

    /* ------------------------------------------------------------------
     | The portals themselves
     |----------------------------------------------------------------- */

    public function test_the_student_portal_shows_the_learner_linked_to_the_account(): void
    {
        $user = $this->studentUser();
        $student = $this->student(['user_id' => $user->id]);

        $this->actingAs($user)->get('/student')
            ->assertOk()
            ->assertSee($student->student_no)
            ->assertSee('notificationMenuOpen', false)
            ->assertSee('portalNotifications', false)
            ->assertSee('Family announcements')
            ->assertSee('Upcoming school calendar')
            ->assertSee('announcements.slice(0, 3)', false)
            ->assertSee('calendarStrip.slice(0, 4)', false);
    }

    public function test_a_student_account_with_no_learner_record_still_renders(): void
    {
        // An account can exist before the Registrar links a record to it. That
        // is an empty state to explain, not a 500.
        $this->actingAs($this->studentUser())->get('/student')->assertOk();
    }

    public function test_the_parent_portal_lists_every_linked_child(): void
    {
        $parent = $this->parentUser();
        $a = $this->student(['parent_user_id' => $parent->id, 'first_name' => 'Ana']);
        $b = $this->student(['parent_user_id' => $parent->id, 'first_name' => 'Bea']);

        // A different family's child must not appear.
        $this->student(['first_name' => 'Carlos']);

        $this->actingAs($parent)->get('/parent')
            ->assertOk()
            ->assertSee($a->student_no)
            ->assertSee($b->student_no)
            ->assertSee('notificationMenuOpen', false)
            ->assertSee('portalNotifications', false)
            ->assertSee('Family announcements')
            ->assertSee('Upcoming school calendar')
            ->assertSee('announcements.slice(0, 3)', false)
            ->assertSee('calendarStrip.slice(0, 4)', false)
            ->assertDontSee('Carlos');
    }

    public function test_a_parent_cannot_reach_another_familys_child(): void
    {
        $parent = $this->parentUser();
        $this->student(['parent_user_id' => $parent->id]);
        $other = $this->student();

        $this->actingAs($parent)
            ->post('/my/corrections', [
                'student_id' => $other->id,
                'field_key' => 'lrn',
                'requested_value' => '111111111111',
                'reason' => 'Not my child at all',
                'document' => $this->pdf(),
            ])
            ->assertNotFound();
    }

    /* ------------------------------------------------------------------
     | Correction requests
     |----------------------------------------------------------------- */

    public function test_a_student_can_file_a_correction_with_a_document(): void
    {
        $user = $this->studentUser();
        $student = $this->student(['user_id' => $user->id]);

        $this->actingAs($user)
            ->post('/my/corrections', [
                'field_key' => 'lrn',
                'requested_value' => '999888777666',
                'reason' => 'The LRN on my PSA record ends in 666.',
                'document' => $this->pdf(),
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $req = DataCorrectionRequest::first();

        $this->assertSame(DataCorrectionRequest::PENDING, $req->status);
        $this->assertSame('136218090518', $req->current_value, 'the record as it stood is snapshotted');
        $this->assertSame('999888777666', $req->requested_value);

        // Nothing has touched the learner record.
        $this->assertSame('136218090518', $student->fresh()->lrn);

        Storage::disk('local')->assertExists($req->document_path);
    }

    public function test_a_correction_without_a_document_is_refused(): void
    {
        $user = $this->studentUser();
        $this->student(['user_id' => $user->id]);

        $this->actingAs($user)
            ->postJson('/my/corrections', [
                'field_key' => 'lrn',
                'requested_value' => '999888777666',
                'reason' => 'The LRN on my PSA record ends in 666.',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('document');

        $this->assertSame(0, DataCorrectionRequest::count());
    }

    public function test_only_one_open_request_per_field(): void
    {
        $user = $this->studentUser();
        $this->student(['user_id' => $user->id]);

        $payload = fn () => [
            'field_key' => 'lrn',
            'requested_value' => '999888777666',
            'reason' => 'The LRN on my PSA record ends in 666.',
            'document' => $this->pdf(),
        ];

        $this->actingAs($user)->post('/my/corrections', $payload())->assertOk();

        $this->actingAs($user)->postJson('/my/corrections', $payload())
            ->assertStatus(422)
            ->assertJsonValidationErrors('field_key');

        $this->assertSame(1, DataCorrectionRequest::count());

        // A different field is still fair game.
        $this->actingAs($user)->post('/my/corrections', [
            'field_key' => 'mother_name',
            'requested_value' => 'Aileen S. Cruz',
            'reason' => 'Middle initial was omitted on the form.',
            'document' => $this->pdf(),
        ])->assertOk();

        $this->assertSame(2, DataCorrectionRequest::count());
    }

    public function test_a_correction_that_matches_the_record_is_refused(): void
    {
        $user = $this->studentUser();
        $this->student(['user_id' => $user->id]);

        $this->actingAs($user)
            ->postJson('/my/corrections', [
                'field_key' => 'lrn',
                'requested_value' => '136218090518',
                'reason' => 'This is what it should say already.',
                'document' => $this->pdf(),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('requested_value');
    }

    public function test_approving_a_correction_writes_the_record_and_closes_the_ticket(): void
    {
        $user = $this->studentUser();
        $student = $this->student(['user_id' => $user->id]);

        $this->actingAs($user)->post('/my/corrections', [
            'field_key' => 'lrn',
            'requested_value' => '999888777666',
            'reason' => 'The LRN on my PSA record ends in 666.',
            'document' => $this->pdf(),
        ])->assertOk();

        $req = DataCorrectionRequest::first();

        $this->actingAs($this->registrar())
            ->postJson("/registrar/corrections/{$req->id}/approve")
            ->assertOk();

        $this->assertSame('999888777666', $student->fresh()->lrn);

        $req->refresh();
        $this->assertSame(DataCorrectionRequest::APPROVED, $req->status);
        $this->assertSame('999888777666', $req->applied_value);
        $this->assertNotNull($req->decided_at);
    }

    public function test_approving_a_name_correction_needs_the_parts_not_a_typed_line(): void
    {
        // Names are stored as parts because SF1 needs Last, First, Middle —
        // and parsing a typed full name apart gets compound Filipino names
        // wrong far too often to do silently.
        $user = $this->studentUser();
        $student = $this->student(['user_id' => $user->id]);

        $this->actingAs($user)->post('/my/corrections', [
            'field_key' => 'full_name',
            'requested_value' => 'Juan Azores Cruz',
            'reason' => 'Middle name was omitted during online admission.',
            'document' => $this->pdf(),
        ])->assertOk();

        $req = DataCorrectionRequest::first();
        $registrar = $this->registrar();

        $this->actingAs($registrar)
            ->postJson("/registrar/corrections/{$req->id}/approve")
            ->assertStatus(422)
            ->assertJsonValidationErrors('first_name');

        $this->actingAs($registrar)
            ->postJson("/registrar/corrections/{$req->id}/approve", [
                'first_name' => 'Juan',
                'middle_name' => 'Azores',
                'last_name' => 'Cruz',
            ])
            ->assertOk();

        $student->refresh();
        $this->assertSame('Azores', $student->middle_name);
    }

    public function test_rejecting_a_correction_requires_a_reason_and_leaves_the_record_alone(): void
    {
        $user = $this->studentUser();
        $student = $this->student(['user_id' => $user->id]);

        $this->actingAs($user)->post('/my/corrections', [
            'field_key' => 'lrn',
            'requested_value' => '999888777666',
            'reason' => 'The LRN on my PSA record ends in 666.',
            'document' => $this->pdf(),
        ])->assertOk();

        $req = DataCorrectionRequest::first();
        $registrar = $this->registrar();

        $this->actingAs($registrar)
            ->postJson("/registrar/corrections/{$req->id}/reject")
            ->assertStatus(422)
            ->assertJsonValidationErrors('note');

        $this->actingAs($registrar)
            ->postJson("/registrar/corrections/{$req->id}/reject", [
                'note' => 'The uploaded certificate is illegible — please re-scan it.',
            ])
            ->assertOk();

        $this->assertSame('136218090518', $student->fresh()->lrn);
        $this->assertSame(DataCorrectionRequest::REJECTED, $req->fresh()->status);
    }

    public function test_a_decided_correction_cannot_be_decided_again(): void
    {
        // The ticket is the evidence that a change was authorised, so it is
        // append-only once decided.
        $user = $this->studentUser();
        $this->student(['user_id' => $user->id]);

        $this->actingAs($user)->post('/my/corrections', [
            'field_key' => 'lrn',
            'requested_value' => '999888777666',
            'reason' => 'The LRN on my PSA record ends in 666.',
            'document' => $this->pdf(),
        ])->assertOk();

        $req = DataCorrectionRequest::first();
        $registrar = $this->registrar();

        $this->actingAs($registrar)->postJson("/registrar/corrections/{$req->id}/approve")->assertOk();

        $this->actingAs($registrar)
            ->postJson("/registrar/corrections/{$req->id}/reject", ['note' => 'Changed my mind entirely.'])
            ->assertStatus(422);

        $this->assertSame(DataCorrectionRequest::APPROVED, $req->fresh()->status);
    }

    public function test_a_family_cannot_reach_the_registrars_decision_endpoints(): void
    {
        $user = $this->studentUser();
        $this->student(['user_id' => $user->id]);

        $this->actingAs($user)->post('/my/corrections', [
            'field_key' => 'lrn',
            'requested_value' => '999888777666',
            'reason' => 'The LRN on my PSA record ends in 666.',
            'document' => $this->pdf(),
        ])->assertOk();

        $req = DataCorrectionRequest::first();

        $this->actingAs($user)->postJson("/registrar/corrections/{$req->id}/approve")->assertForbidden();
    }

    /* ------------------------------------------------------------------
     | Section transfer requests
     |----------------------------------------------------------------- */

    public function test_a_transfer_needs_a_published_section_to_move_from(): void
    {
        // While sectioning is a draft the Registrar moves learners directly,
        // and the family has not been shown a placement to object to.
        $parent = $this->parentUser();
        $draft = $this->section(['is_finalized' => false]);
        $student = $this->student(['parent_user_id' => $parent->id, 'section_id' => $draft->id]);
        $this->section();

        $this->assertFalse(SectionTransferRequest::eligibility($student)['allowed']);

        $this->actingAs($parent)
            ->postJson('/my/transfers', [
                'student_id' => $student->id,
                'to_section_id' => Section::latest('id')->first()->id,
                'reason' => 'Sibling is in the other section.',
            ])
            ->assertStatus(422);
    }

    public function test_a_parent_can_request_a_transfer_within_the_same_grade(): void
    {
        $parent = $this->parentUser();
        $from = $this->section(['name' => 'St. Agnes']);
        $to = $this->section(['name' => 'St. Dominic']);
        $student = $this->student(['parent_user_id' => $parent->id, 'section_id' => $from->id]);

        $this->actingAs($parent)
            ->postJson('/my/transfers', [
                'student_id' => $student->id,
                'to_section_id' => $to->id,
                'reason' => 'Transportation conflict with the current schedule.',
            ])
            ->assertOk();

        $req = SectionTransferRequest::first();
        $this->assertSame(SectionTransferRequest::PENDING, $req->status);
        $this->assertSame($from->id, $req->from_section_id);

        // The learner has not moved.
        $this->assertSame($from->id, $student->fresh()->section_id);
    }

    public function test_a_transfer_across_grade_levels_is_refused(): void
    {
        $parent = $this->parentUser();
        $from = $this->section();
        $student = $this->student(['parent_user_id' => $parent->id, 'section_id' => $from->id]);

        $otherGrade = $this->section(['grade_level' => 'Grade 9']);

        $this->actingAs($parent)
            ->postJson('/my/transfers', [
                'student_id' => $student->id,
                'to_section_id' => $otherGrade->id,
                'reason' => 'We would prefer the higher grade level.',
            ])
            ->assertStatus(422);

        $this->assertSame(0, SectionTransferRequest::count());
    }

    public function test_only_one_open_transfer_request_at_a_time(): void
    {
        $parent = $this->parentUser();
        $from = $this->section();
        $to = $this->section();
        $student = $this->student(['parent_user_id' => $parent->id, 'section_id' => $from->id]);

        $body = [
            'student_id' => $student->id,
            'to_section_id' => $to->id,
            'reason' => 'Transportation conflict with the current schedule.',
        ];

        $this->actingAs($parent)->postJson('/my/transfers', $body)->assertOk();
        $this->actingAs($parent)->postJson('/my/transfers', $body)->assertStatus(422);

        $this->assertSame(1, SectionTransferRequest::count());
    }

    public function test_a_short_reason_is_refused(): void
    {
        $parent = $this->parentUser();
        $from = $this->section();
        $to = $this->section();
        $student = $this->student(['parent_user_id' => $parent->id, 'section_id' => $from->id]);

        $this->actingAs($parent)
            ->postJson('/my/transfers', [
                'student_id' => $student->id,
                'to_section_id' => $to->id,
                'reason' => 'pls',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('reason');
    }

    public function test_approving_a_transfer_moves_the_learner(): void
    {
        $parent = $this->parentUser();
        $from = $this->section(['name' => 'St. Agnes']);
        $to = $this->section(['name' => 'St. Dominic']);
        $student = $this->student(['parent_user_id' => $parent->id, 'section_id' => $from->id]);

        $this->actingAs($parent)->postJson('/my/transfers', [
            'student_id' => $student->id,
            'to_section_id' => $to->id,
            'reason' => 'Transportation conflict with the current schedule.',
        ])->assertOk();

        $req = SectionTransferRequest::first();

        $this->actingAs($this->registrar())
            ->postJson("/registrar/transfers/{$req->id}/approve")
            ->assertOk();

        $this->assertSame($to->id, $student->fresh()->section_id);
        $this->assertSame(SectionTransferRequest::APPROVED, $req->fresh()->status);
    }

    public function test_approving_into_a_full_section_is_refused(): void
    {
        $parent = $this->parentUser();
        $from = $this->section();
        $to = $this->section(['capacity' => 1]);
        $student = $this->student(['parent_user_id' => $parent->id, 'section_id' => $from->id]);

        // Fill the target.
        $this->student(['section_id' => $to->id]);

        $this->actingAs($parent)->postJson('/my/transfers', [
            'student_id' => $student->id,
            'to_section_id' => $to->id,
            'reason' => 'Sibling is already in that section.',
        ])->assertOk();

        $req = SectionTransferRequest::first();

        $this->actingAs($this->registrar())
            ->postJson("/registrar/transfers/{$req->id}/approve")
            ->assertStatus(422);

        $this->assertSame($from->id, $student->fresh()->section_id);
        $this->assertSame(SectionTransferRequest::PENDING, $req->fresh()->status);
    }

    public function test_rejecting_a_transfer_requires_a_reason_and_leaves_the_learner_put(): void
    {
        $parent = $this->parentUser();
        $from = $this->section();
        $to = $this->section();
        $student = $this->student(['parent_user_id' => $parent->id, 'section_id' => $from->id]);

        $this->actingAs($parent)->postJson('/my/transfers', [
            'student_id' => $student->id,
            'to_section_id' => $to->id,
            'reason' => 'Transportation conflict with the current schedule.',
        ])->assertOk();

        $req = SectionTransferRequest::first();
        $registrar = $this->registrar();

        $this->actingAs($registrar)
            ->postJson("/registrar/transfers/{$req->id}/reject")
            ->assertStatus(422)
            ->assertJsonValidationErrors('note');

        $this->actingAs($registrar)
            ->postJson("/registrar/transfers/{$req->id}/reject", [
                'note' => 'That section has reached its maximum of 35 students.',
            ])
            ->assertOk();

        $this->assertSame($from->id, $student->fresh()->section_id);
        $this->assertSame(SectionTransferRequest::REJECTED, $req->fresh()->status);
    }

    /* ------------------------------------------------------------------
     | Parent Portal requirement by band
     |----------------------------------------------------------------- */

    public function test_the_parent_portal_is_compulsory_through_elementary(): void
    {
        $elem = $this->student(['grade_level' => 'Grade 3']);

        $this->assertTrue($elem->parentPortalRequired());
        $this->assertTrue($elem->parentPortalEnabled());

        $parent = $this->parentUser();
        $elem->forceFill(['parent_user_id' => $parent->id])->save();

        $this->actingAs($parent)
            ->patchJson('/my/parent-access', ['student_id' => $elem->id, 'enabled' => false])
            ->assertStatus(422);

        $this->assertTrue($elem->fresh()->parentPortalEnabled());
    }

    public function test_the_parent_portal_is_optional_from_junior_high_up(): void
    {
        $parent = $this->parentUser();
        $jhs = $this->student(['grade_level' => 'Grade 8', 'parent_user_id' => $parent->id]);

        $this->assertFalse($jhs->parentPortalRequired());
        // Null means "not asked yet", so the band default still stands.
        $this->assertTrue($jhs->parentPortalEnabled());

        $this->actingAs($parent)
            ->patchJson('/my/parent-access', ['student_id' => $jhs->id, 'enabled' => false])
            ->assertOk();

        $this->assertFalse($jhs->fresh()->parentPortalEnabled());
    }

    public function test_portal_access_cannot_be_changed_once_the_learner_has_left(): void
    {
        // Withdrawing does not delete the record — the school still holds it —
        // so without this guard a departed family would keep toggling access
        // they no longer have.
        $parent = $this->parentUser();
        $student = $this->student([
            'grade_level' => 'Grade 8',
            'parent_user_id' => $parent->id,
            'student_status' => Student::WITHDRAWN,
        ]);

        $this->actingAs($parent)
            ->patchJson('/my/parent-access', ['student_id' => $student->id, 'enabled' => false])
            ->assertStatus(422);

        $this->assertTrue($student->fresh()->parentPortalEnabled());
    }

    public function test_the_grade_band_is_derived_from_the_grade_label(): void
    {
        $this->assertSame('elem', $this->student(['grade_level' => 'Grade 6'])->gradeBand());
        $this->assertSame('jhs', $this->student(['grade_level' => 'Grade 7'])->gradeBand());
        $this->assertSame('shs', $this->student(['grade_level' => 'Grade 11'])->gradeBand());
        $this->assertSame('shs', $this->student(['grade_level' => 'Grade 12', 'strand' => 'stem'])->gradeBand());
    }

    /* ------------------------------------------------------------------
     | First-login password gate
     |----------------------------------------------------------------- */

    public function test_a_temporary_credential_only_reaches_the_change_password_screen(): void
    {
        $user = $this->studentUser();
        $user->forceFill(['must_change_password' => true])->save();
        $this->student(['user_id' => $user->id]);

        $this->actingAs($user)->get('/student')->assertRedirect(route('password.change'));
        $this->actingAs($user)->get(route('password.change'))->assertOk();
    }

    public function test_the_gate_answers_json_callers_with_a_redirect_target(): void
    {
        // The portals call JSON endpoints; an HTML redirect is useless to them.
        $user = $this->studentUser();
        $user->forceFill(['must_change_password' => true])->save();
        $this->student(['user_id' => $user->id]);

        $this->actingAs($user)
            ->postJson('/my/corrections', [])
            ->assertStatus(423)
            ->assertJsonPath('redirect', route('password.change'));
    }

    public function test_signing_out_always_works_while_the_gate_is_up(): void
    {
        // A screen you cannot leave is not a security control.
        $user = $this->studentUser();
        $user->forceFill(['must_change_password' => true])->save();

        $this->actingAs($user)->post('/logout')->assertRedirect(route('portal.login'));
        $this->assertGuest();
    }

    public function test_setting_a_password_clears_the_gate(): void
    {
        $user = $this->studentUser();
        $user->forceFill([
            'password' => Hash::make('MMSC-2012-ab3d'),
            'must_change_password' => true,
        ])->save();
        $this->student(['user_id' => $user->id]);

        $this->actingAs($user)->post(route('password.change.store'), [
            'current_password' => 'MMSC-2012-ab3d',
            'password' => 'RealPassword1',
            'password_confirmation' => 'RealPassword1',
        ])->assertRedirect(route('student.portal'));

        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertNotNull($user->password_changed_at);
        $this->assertTrue(Hash::check('RealPassword1', $user->password));
        Mail::assertSent(PasswordChangedNotification::class, fn (PasswordChangedNotification $mail) => $mail->hasTo($user->email));
        Mail::assertSent(AdminSystemNotification::class, fn (AdminSystemNotification $mail) => $mail->hasTo('mmsc.isdev@gmail.com')
            && $mail->subjectLine === 'Account password changed'
            && ! in_array('RealPassword1', $mail->details, true));

        $this->actingAs($user)->get('/student')->assertOk();
    }

    public function test_a_signed_in_password_change_notifies_the_user_and_system_inbox(): void
    {
        $user = $this->studentUser();

        $this->actingAs($user)->postJson('/account/password', [
            'current_password' => 'password',
            'password' => 'FreshPassword123',
            'password_confirmation' => 'FreshPassword123',
        ])->assertOk();

        Mail::assertSent(PasswordChangedNotification::class, fn (PasswordChangedNotification $mail) => $mail->hasTo($user->email)
            && $mail->userName === $user->name
            && $mail->userEmail === $user->email);
        Mail::assertSent(AdminSystemNotification::class, fn (AdminSystemNotification $mail) => $mail->hasTo('mmsc.isdev@gmail.com')
            && $mail->subjectLine === 'Account password changed'
            && $mail->details['Account email'] === $user->email
            && ! in_array('FreshPassword123', $mail->details, true));
    }

    public function test_a_password_reset_notifies_the_user_and_system_inbox(): void
    {
        $user = $this->studentUser();
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'ResetPassword123',
            'password_confirmation' => 'ResetPassword123',
        ])->assertRedirect(route('password.request'))
            ->assertSessionHas('status', 'reset-complete');

        Mail::assertSent(PasswordChangedNotification::class, fn (PasswordChangedNotification $mail) => $mail->hasTo($user->email));
        Mail::assertSent(AdminSystemNotification::class, fn (AdminSystemNotification $mail) => $mail->hasTo('mmsc.isdev@gmail.com')
            && $mail->details['Change method'] === 'Password reset'
            && ! in_array('ResetPassword123', $mail->details, true));
    }

    public function test_the_new_password_cannot_be_the_temporary_one(): void
    {
        // Keeping the emailed password leaves the account exactly as exposed
        // as it was, which is the whole thing this gate exists to fix.
        $user = $this->studentUser();
        $user->forceFill([
            'password' => Hash::make('MMSC-2012-ab3d'),
            'must_change_password' => true,
        ])->save();

        $this->actingAs($user)->post(route('password.change.store'), [
            'current_password' => 'MMSC-2012-ab3d',
            'password' => 'MMSC-2012-ab3d',
            'password_confirmation' => 'MMSC-2012-ab3d',
        ])->assertSessionHasErrors('password');

        $this->assertTrue($user->fresh()->must_change_password);
    }

    public function test_a_wrong_temporary_password_is_refused(): void
    {
        $user = $this->studentUser();
        $user->forceFill([
            'password' => Hash::make('MMSC-2012-ab3d'),
            'must_change_password' => true,
        ])->save();

        $this->actingAs($user)->post(route('password.change.store'), [
            'current_password' => 'not-the-one',
            'password' => 'RealPassword1',
            'password_confirmation' => 'RealPassword1',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue($user->fresh()->must_change_password);
    }

    /* ------------------------------------------------------------------
     | Signing in with a student number
     |----------------------------------------------------------------- */

    public function test_a_learner_can_sign_in_with_their_student_number(): void
    {
        $user = $this->studentUser();
        $user->forceFill(['password' => Hash::make('RealPassword1')])->save();
        $student = $this->student(['user_id' => $user->id]);

        $this->post('/login', [
            'email' => $student->student_no,
            'password' => 'RealPassword1',
        ])->assertRedirect(route('student.portal'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_an_unknown_student_number_fails_like_any_bad_credential(): void
    {
        $this->post('/login', ['email' => '2026-99999', 'password' => 'whatever'])
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }
}
