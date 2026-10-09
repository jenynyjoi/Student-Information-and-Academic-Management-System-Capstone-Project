<?php

namespace Tests\Feature;

use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\DocumentRequirement;
use App\Models\SchoolYear;
use App\Support\EApplicationSheet;
use App\Support\PdfRenderer;
use App\Support\SchoolCalendar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdmissionApplicationTest extends TestCase
{
    use RefreshDatabase;

    private static int $lrnSequence = 100000000000;

    /** @return array<string, mixed> */
    private function identity(): array
    {
        return [
            'admission_applicant' => [
                'google_id' => 'google-123',
                'email' => 'maria.santos@gmail.com',
                'name' => 'Maria Santos',
                'avatar' => null,
            ],
        ];
    }

    public function test_guest_cannot_touch_admission_endpoints(): void
    {
        $this->postJson('/apply-now/step', ['step' => 0])->assertStatus(401);
        $this->postJson('/apply-now/submit', ['consent' => true])->assertStatus(401);
    }

    public function test_apply_now_page_renders_for_guest(): void
    {
        $this->get('/apply-now')
            ->assertOk()
            ->assertSee('MMSC Online Admissions')
            ->assertSee('Specify School Year Completed')
            ->assertSee('Specify Last School Year Attended')
            ->assertSee('Other');
    }

    public function test_transferee_grade_options_are_limited_to_the_selected_program_band(): void
    {
        $options = AdmissionApplication::formOptions()['lastGradesByLevel'];

        $this->assertSame(['Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6'], $options['elem']);
        $this->assertSame(['Grade 7', 'Grade 8', 'Grade 9', 'Grade 10'], $options['jhs']);
        $this->assertSame(['Grade 11', 'Grade 12'], $options['shs']);
    }

    public function test_school_year_options_follow_the_active_school_year(): void
    {
        SchoolYear::create([
            'academic_year' => '2026-2027',
            'status' => SchoolYear::ACTIVE,
        ]);

        $this->assertSame([
            'SY 2025-2026',
            'SY 2024-2025',
            'SY 2023-2024',
            'SY 2022-2023',
            'SY 2021-2022',
            'Other',
        ], AdmissionApplication::formOptions()['schoolYears']);

        SchoolYear::query()->update(['status' => SchoolYear::CLOSED]);
        SchoolYear::create([
            'academic_year' => '2027-2028',
            'status' => SchoolYear::ACTIVE,
        ]);

        $this->assertSame('SY 2026-2027', AdmissionApplication::formOptions()['schoolYears'][0]);
        SchoolCalendar::forget();
    }

    public function test_existing_school_year_values_are_normalized_to_the_new_format(): void
    {
        $application = new AdmissionApplication([
            'school_year_completed' => 'SY 2025–2026',
            'school_year_completed_other' => 'SY 2018–2019',
        ]);

        $this->assertSame('SY 2025-2026', $application->school_year_completed);
        $this->assertSame('SY 2018-2019', $application->school_year_completed_other);
    }

    public function test_personal_dropdown_options_are_shared_with_walk_in_intake(): void
    {
        $options = AdmissionApplication::formOptions();

        $this->assertSame(['Filipino', 'American', 'Australian', 'Canadian', 'Chinese', 'Indian', 'Japanese', 'Korean', 'Singaporean'], $options['nationalities']);
        $this->assertSame(['Roman Catholic', 'Christian / Born Again', 'Iglesia ni Cristo', 'Islam'], $options['religions']);
        $this->assertSame(['Tagalog', 'English', 'Cebuano / Bisaya', 'Ilocano', 'Hiligaynon', 'Bicolano', 'Waray', 'Kapampangan', 'Pangasinan'], $options['motherTongues']);
    }

    public function test_other_school_year_is_saved_and_used_on_the_application_sheet(): void
    {
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', [
                'step' => 0,
                'target_step' => 1,
                'grade_level' => 'jhs',
                'applicant_type' => 'new',
                'prev_school_name' => 'Community Learning Center',
                'prev_school_type' => 'Private',
                'school_year_completed' => 'Other',
                'school_year_completed_other' => 'SY 2018–2019',
                'lrn' => '123456789012',
                'voucher_status' => 'no',
            ])
            ->assertOk()
            ->assertJsonPath('application.fields.school_year_completed', 'Other')
            ->assertJsonPath('application.fields.school_year_completed_other', 'SY 2018-2019');

        $application = AdmissionApplication::sole();
        $this->assertSame('SY 2018-2019', $application->school_year_completed_other);
        $this->assertSame('SY 2018-2019', EApplicationSheet::fields($application)['last_school_year_completed']);
    }

    public function test_other_school_year_requires_a_value_before_advancing(): void
    {
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', [
                'step' => 0,
                'target_step' => 1,
                'grade_level' => 'jhs',
                'applicant_type' => 'new',
                'prev_school_name' => 'Community Learning Center',
                'prev_school_type' => 'Private',
                'school_year_completed' => 'Other',
                'lrn' => '123456789012',
                'voucher_status' => 'no',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('school_year_completed_other');

        $this->assertSame('Other', AdmissionApplication::sole()->school_year_completed);
        $this->assertSame(0, AdmissionApplication::sole()->current_step);
    }

    public function test_other_school_year_must_use_the_school_year_format(): void
    {
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', [
                'step' => 0,
                'target_step' => 1,
                'grade_level' => 'jhs',
                'applicant_type' => 'new',
                'prev_school_name' => 'Community Learning Center',
                'prev_school_type' => 'Private',
                'school_year_completed' => 'Other',
                'school_year_completed_other' => '2025-2027',
                'lrn' => '123456789012',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('school_year_completed_other');
    }

    public function test_transferee_other_school_year_is_used_as_the_year_attended_on_the_application_sheet(): void
    {
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', [
                'step' => 0,
                'target_step' => 1,
                'grade_level' => 'jhs',
                'applicant_type' => 'transferee',
                'prev_school_name' => 'Community Learning Center',
                'prev_school_type' => 'Private',
                'last_grade_completed' => 'Grade 8',
                'school_year_completed' => 'Other',
                'school_year_completed_other' => 'SY 2017–2018',
                'lrn' => '123456789012',
                'voucher_status' => 'no',
            ])
            ->assertOk()
            ->assertJsonPath('application.fields.school_year_completed_other', 'SY 2017-2018');

        $application = AdmissionApplication::sole();
        $this->assertSame('SY 2017-2018', EApplicationSheet::fields($application)['last_school_year_attended']);
    }

    public function test_saving_the_program_step_creates_a_draft(): void
    {
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', [
                'step' => 0,
                'grade_level' => 'shs',
                'shs_track' => 'academic',
                'shs_strand' => 'stem',
                'applicant_type' => 'new',
            ])
            ->assertOk()
            ->assertJsonPath('application.fields.shs_strand', 'stem');

        $application = AdmissionApplication::sole();

        $this->assertSame('draft', $application->status);
        $this->assertSame('google-123', $application->google_id);
        $this->assertNull($application->reference_code);
    }

    public function test_public_school_grade_ten_completers_are_auto_enrolled_in_the_shs_voucher_route(): void
    {
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', [
                'step' => 0,
                'grade_level' => 'shs',
                'applicant_type' => 'new',
                'prev_school_type' => 'Public',
                'voucher_status' => 'no',
                'voucher_type' => '',
                'lrn' => '123456789012',
            ])
            ->assertOk()
            ->assertJsonPath('application.fields.voucher_status', 'yes')
            ->assertJsonPath('application.fields.voucher_type', 'Public JHS Graduate');

        $application = AdmissionApplication::sole();

        $this->assertSame('yes', $application->voucher_status);
        $this->assertSame('Public JHS Graduate', $application->voucher_type);

        $documentKeys = collect($application->documentChecklist())->pluck('key')->all();
        $this->assertNotContains('voucher', $documentKeys);
        $this->assertNotContains('esc', $documentKeys);
    }

    public function test_private_school_applicants_cannot_select_the_automatic_public_jhs_route(): void
    {
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', [
                'step' => 0,
                'grade_level' => 'shs',
                'applicant_type' => 'new',
                'prev_school_type' => 'Private',
                'voucher_status' => 'yes',
                'voucher_type' => 'Public JHS Graduate',
                'lrn' => '123456789012',
            ])
            ->assertOk()
            ->assertJsonPath('application.fields.voucher_status', 'no')
            ->assertJsonPath('application.fields.voucher_type', null);

        $this->assertNull(AdmissionApplication::sole()->voucher_type);
    }

    public function test_automatic_public_jhs_eligibility_does_not_add_a_voucher_upload_even_if_configured(): void
    {
        DocumentRequirement::create(['doc_key' => 'voucher', 'is_required' => true]);
        SchoolCalendar::forget();

        $application = new AdmissionApplication([
            'grade_level' => 'shs',
            'applicant_type' => 'new',
            'prev_school_type' => 'Public',
            'voucher_status' => 'yes',
            'voucher_type' => 'Public JHS Graduate',
        ]);

        $documentKeys = collect($application->documentChecklist())->pluck('key')->all();

        $this->assertNotContains('voucher', $documentKeys);
        $this->assertNotContains('esc', $documentKeys);
    }

    public function test_strand_is_cleared_when_the_program_is_not_senior_high(): void
    {
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', [
                'step' => 0,
                'grade_level' => 'elem',
                'shs_track' => 'academic',
                'shs_strand' => 'stem',
            ])
            ->assertOk();

        $application = AdmissionApplication::sole();

        $this->assertNull($application->shs_track);
        $this->assertNull($application->shs_strand);
    }

    public function test_strand_is_rejected_when_it_does_not_belong_to_the_track(): void
    {
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', [
                'step' => 0,
                'grade_level' => 'shs',
                'shs_track' => 'academic',
                'shs_strand' => 'cookery', // a TechVoc strand
            ])
            ->assertOk();

        $this->assertNull(AdmissionApplication::sole()->shs_strand);
    }

    public function test_voucher_is_not_offered_below_junior_high(): void
    {
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', [
                'step' => 0,
                'grade_level' => 'elem',
                'voucher_status' => 'yes',
                'voucher_type' => 'PEAC ESC Grantee',
            ])
            ->assertOk();

        $application = AdmissionApplication::sole();

        $this->assertSame('no', $application->voucher_status);
        $this->assertNull($application->voucher_type);
    }

    public function test_lrn_must_be_twelve_digits(): void
    {
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', ['step' => 0, 'lrn' => '123'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('lrn')
            ->assertJsonPath('errors.lrn.0', 'The LRN must contain exactly 12 digits and numbers only.');
    }

    public function test_lrn_rejects_non_numeric_characters_even_when_it_contains_twelve_digits(): void
    {
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', ['step' => 0, 'lrn' => '12345678901A'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('lrn')
            ->assertJsonPath('errors.lrn.0', 'The LRN must contain exactly 12 digits and numbers only.');
    }

    public function test_lrn_rejects_more_than_twelve_digits(): void
    {
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', ['step' => 0, 'lrn' => '1234567890123'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('lrn')
            ->assertJsonPath('errors.lrn.0', 'The LRN must contain exactly 12 digits and numbers only.');
    }

    public function test_personal_step_normalises_mobiles_and_drops_blank_siblings(): void
    {
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', [
                'step' => 1,
                'first_name' => 'Juan',
                'guardian_mobile' => '0917 123 4567',
                'has_sibling' => true,
                'siblings' => [
                    ['name' => 'Ana', 'grade' => 'Grade 8'],
                    ['name' => '', 'grade' => ''],
                ],
            ])
            ->assertOk();

        $application = AdmissionApplication::sole();

        $this->assertSame('09171234567', $application->guardian_mobile);
        $this->assertCount(1, $application->siblings);
    }

    public function test_no_middle_name_wins_over_a_typed_middle_name(): void
    {
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', [
                'step' => 1,
                'middle_name' => 'Reyes',
                'no_middle_name' => true,
            ])
            ->assertOk();

        $this->assertNull(AdmissionApplication::sole()->middle_name);
    }

    public function test_submission_is_blocked_while_required_fields_are_missing(): void
    {
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', ['step' => 0, 'grade_level' => 'elem'])
            ->assertOk();

        $this->withSession($this->identity())
            ->postJson('/apply-now/submit', ['consent' => true])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['applicant_type', 'first_name', 'guardian_name']);

        $this->assertNull(AdmissionApplication::sole()->submitted_at);
    }

    public function test_submission_requires_consent(): void
    {
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', ['step' => 0, 'grade_level' => 'elem'])
            ->assertOk();

        $this->withSession($this->identity())
            ->postJson('/apply-now/submit', ['consent' => false])
            ->assertStatus(422)
            ->assertJsonValidationErrors('consent');
    }

    public function test_documents_step_blocks_advancing_to_review(): void
    {
        Storage::fake('local');

        $this->completeDraft(withDocuments: false);

        // Step 3 -> step 4 with nothing uploaded.
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', ['step' => 2, 'target_step' => 3])
            ->assertStatus(422)
            ->assertJsonValidationErrors('documents');

        $this->assertSame(2, AdmissionApplication::sole()->current_step, 'a rejected step must not advance the draft');

        foreach (['psa', 'photo', 'sf9'] as $key) {
            $this->withSession($this->identity())->postJson('/apply-now/documents', [
                'doc_key' => $key,
                'file' => UploadedFile::fake()->create("{$key}.pdf", 200, 'application/pdf'),
            ])->assertOk();
        }

        $this->withSession($this->identity())
            ->postJson('/apply-now/step', ['step' => 2, 'target_step' => 3])
            ->assertOk();

        $this->assertSame(3, AdmissionApplication::sole()->current_step);
    }

    public function test_each_step_must_be_complete_before_moving_forward(): void
    {
        // Nothing filled in: step 1 cannot be left.
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', ['step' => 0, 'target_step' => 1])
            ->assertStatus(422)
            ->assertJsonValidationErrors('grade_level');

        $this->withSession($this->identity())->postJson('/apply-now/step', [
            'step' => 0,
            'target_step' => 1,
            'grade_level' => 'elem',
            'applicant_type' => 'new',
            'prev_school_name' => 'Little Learners Academy',
            'prev_school_type' => 'Private',
            'school_year_completed' => 'SY 2024-2025',
            'lrn' => '123456789012',
        ])->assertOk();

        // Step 2 is still empty, so the applicant cannot reach the documents.
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', ['step' => 1, 'target_step' => 2])
            ->assertStatus(422)
            ->assertJsonValidationErrors('first_name');
    }

    public function test_skipping_ahead_validates_every_step_in_between(): void
    {
        // Program step is complete, personal step is not — jumping straight to
        // review from the progress bar must still be caught.
        $this->withSession($this->identity())->postJson('/apply-now/step', [
            'step' => 0,
            'grade_level' => 'elem',
            'applicant_type' => 'new',
            'prev_school_name' => 'Little Learners Academy',
            'prev_school_type' => 'Private',
            'school_year_completed' => 'SY 2024-2025',
            'lrn' => '123456789012',
        ])->assertOk();

        $this->withSession($this->identity())
            ->postJson('/apply-now/step', ['step' => 0, 'target_step' => 3])
            ->assertStatus(422)
            ->assertJsonValidationErrors('first_name');
    }

    public function test_saving_in_place_and_going_back_stay_draft_tolerant(): void
    {
        // A half-filled step still saves, so work is never lost to the gate.
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', ['step' => 0, 'grade_level' => 'shs'])
            ->assertOk();

        $this->assertSame('shs', AdmissionApplication::sole()->grade_level);

        // And retreating from a step never requires it to be complete.
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', ['step' => 1, 'target_step' => 0])
            ->assertOk();
    }

    public function test_only_identity_photo_and_report_card_are_asked_of_everyone(): void
    {
        $default = ['psa', 'photo', 'sf9'];

        foreach (['elem', 'jhs', 'shs'] as $level) {
            foreach (['new', 'transferee'] as $type) {
                $application = new AdmissionApplication(['grade_level' => $level, 'applicant_type' => $type]);
                $keys = collect($application->documentChecklist())->pluck('key')->all();

                // Good moral is the only conditional document on by default,
                // and only for transferees. Nothing else may appear unasked.
                $expected = $type === 'transferee' ? [...$default, 'moral'] : $default;

                $this->assertSame($expected, $keys, "checklist for {$level}/{$type}");
            }
        }
    }

    public function test_the_report_card_is_labelled_for_the_grade_being_entered(): void
    {
        $labels = [
            ['elem', 'new', 'Kindergarten Completion Record'],
            ['jhs', 'new', 'Grade 6 SF9 / Report Card'],
            ['shs', 'new', 'Grade 10 SF9 / Report Card'],
            ['shs', 'transferee', 'Grade 11 SF9 / Report Card'],
            // Transferees into Grades 2–6 and 8–10 have no single prior grade.
            ['elem', 'transferee', 'SF9 / Report Card'],
            ['jhs', 'transferee', 'SF9 / Report Card'],
        ];

        foreach ($labels as [$level, $type, $expected]) {
            $application = new AdmissionApplication(['grade_level' => $level, 'applicant_type' => $type]);

            $sf9 = collect($application->documentChecklist())->firstWhere('key', 'sf9');

            $this->assertSame($expected, $sf9['name'], "SF9 label for {$level}/{$type}");
            $this->assertTrue($sf9['required'], 'the academic record is never optional');
        }
    }

    public function test_completion_certificate_is_hidden_unless_school_policy_asks_for_it(): void
    {
        $grade11 = new AdmissionApplication(['grade_level' => 'shs', 'applicant_type' => 'new']);
        $this->assertNotContains('completion', collect($grade11->documentChecklist())->pluck('key')->all());

        config(['mmsc.admission.documents.completion_for' => ['shs:new']]);

        $this->assertContains('completion', collect($grade11->documentChecklist())->pluck('key')->all());
    }

    public function test_good_moral_can_be_extended_to_other_applicants_by_policy(): void
    {
        $grade11 = new AdmissionApplication(['grade_level' => 'shs', 'applicant_type' => 'new']);
        $this->assertNotContains('moral', collect($grade11->documentChecklist())->pluck('key')->all());

        config(['mmsc.admission.documents.good_moral_for' => ['transferee', 'shs']]);

        $moral = collect($grade11->documentChecklist())->firstWhere('key', 'moral');

        $this->assertNotNull($moral);
        $this->assertTrue($moral['required'], 'when MMSC asks for it, it is required — not optional');
    }

    public function test_subsidy_documents_appear_only_for_the_declared_voucher_route(): void
    {
        // "Non-ESC" contains "ESC" — a substring check would misfile this one.
        $qva = new AdmissionApplication([
            'grade_level' => 'shs',
            'applicant_type' => 'new',
            'voucher_status' => 'yes',
            'voucher_type' => 'Private JHS Non-ESC Graduate (QVA Applicant)',
        ]);
        $keys = collect($qva->documentChecklist())->pluck('key')->all();
        $this->assertContains('voucher', $keys);
        $this->assertNotContains('esc', $keys);

        $esc = new AdmissionApplication([
            'grade_level' => 'jhs',
            'applicant_type' => 'transferee',
            'voucher_status' => 'yes',
            'voucher_type' => 'PEAC ESC Grantee',
        ]);
        $keys = collect($esc->documentChecklist())->pluck('key')->all();
        $this->assertContains('esc', $keys);
        $this->assertNotContains('voucher', $keys);

        // Declining a voucher asks for neither.
        $none = new AdmissionApplication([
            'grade_level' => 'shs',
            'applicant_type' => 'new',
            'voucher_status' => 'no',
        ]);
        $keys = collect($none->documentChecklist())->pluck('key')->all();
        $this->assertNotContains('esc', $keys);
        $this->assertNotContains('voucher', $keys);
    }

    public function test_a_declared_subsidy_document_is_actually_required(): void
    {
        // A declared ESC/voucher subsidy must gate submission like any other
        // required document — not ride through unverified just because the
        // applicant typed a route into the form.
        $esc = new AdmissionApplication([
            'grade_level' => 'jhs',
            'applicant_type' => 'transferee',
            'voucher_status' => 'yes',
            'voucher_type' => 'PEAC ESC Grantee',
        ]);
        $escDoc = collect($esc->documentChecklist())->firstWhere('key', 'esc');
        $this->assertTrue($escDoc['required']);

        $qva = new AdmissionApplication([
            'grade_level' => 'shs',
            'applicant_type' => 'new',
            'voucher_status' => 'yes',
            'voucher_type' => 'Private JHS Non-ESC Graduate (QVA Applicant)',
        ]);
        $voucherDoc = collect($qva->documentChecklist())->firstWhere('key', 'voucher');
        $this->assertTrue($voucherDoc['required']);
    }

    public function test_configured_subsidy_requirements_do_not_apply_to_non_subsidy_applicants(): void
    {
        DocumentRequirement::create(['doc_key' => 'esc', 'is_required' => true]);
        DocumentRequirement::create(['doc_key' => 'voucher', 'is_required' => true]);
        SchoolCalendar::forget();

        $application = new AdmissionApplication([
            'grade_level' => 'shs',
            'applicant_type' => 'new',
            'voucher_status' => 'no',
        ]);

        $keys = collect($application->documentChecklist())->pluck('key')->all();

        $this->assertNotContains('esc', $keys);
        $this->assertNotContains('voucher', $keys);
    }

    public function test_deferring_the_report_card_marks_the_application_provisional(): void
    {
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', ['step' => 0, 'grade_level' => 'elem', 'applicant_type' => 'new'])
            ->assertOk();

        $this->withSession($this->identity())
            ->postJson('/apply-now/documents/to-follow', [
                'doc_key' => 'sf9',
                'reason' => 'Previous school has not released the document yet',
                'expected_at' => now()->addDays(20)->toDateString(),
            ])
            ->assertOk()
            ->assertJsonPath('application.provisional', true)
            ->assertJsonPath('application.documents.2.review_status', AdmissionDocument::TO_FOLLOW_PENDING);

        $this->assertTrue(AdmissionApplication::sole()->load('documents')->isProvisional());
    }

    public function test_deferring_a_document_requires_a_reason(): void
    {
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', ['step' => 0, 'grade_level' => 'elem', 'applicant_type' => 'new'])
            ->assertOk();

        // A deferral is a request the Registrar has to answer, so it may not be
        // filed blind — MMSC needs the why. The submission deadline is MMSC's
        // own fixed date, not something the applicant estimates.
        $this->withSession($this->identity())
            ->postJson('/apply-now/documents/to-follow', ['doc_key' => 'sf9'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['reason']);

        $this->withSession($this->identity())
            ->postJson('/apply-now/documents/to-follow', [
                'doc_key' => 'sf9',
                'reason' => 'Still being processed',
            ])
            ->assertOk()
            ->assertJsonPath('application.documents.2.review_status', AdmissionDocument::TO_FOLLOW_PENDING);
    }

    public function test_a_document_outside_the_checklist_is_rejected(): void
    {
        Storage::fake('local');

        $this->withSession($this->identity())
            ->postJson('/apply-now/step', ['step' => 0, 'grade_level' => 'elem', 'applicant_type' => 'new'])
            ->assertOk();

        // Elementary applicants never owe the SHS voucher.
        $this->withSession($this->identity())
            ->postJson('/apply-now/documents', [
                'doc_key' => 'voucher',
                'file' => UploadedFile::fake()->create('voucher.pdf', 100, 'application/pdf'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('doc_key');
    }

    public function test_the_psa_and_id_photo_cannot_be_deferred(): void
    {
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', ['step' => 0, 'grade_level' => 'elem', 'applicant_type' => 'new'])
            ->assertOk();

        foreach (['psa', 'photo'] as $key) {
            $this->withSession($this->identity())
                ->postJson('/apply-now/documents/to-follow', ['doc_key' => $key])
                ->assertStatus(422)
                ->assertJsonValidationErrors('doc_key');
        }
    }

    public function test_a_stale_deferral_on_a_non_deferrable_document_is_ignored(): void
    {
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', ['step' => 0, 'grade_level' => 'elem', 'applicant_type' => 'new'])
            ->assertOk();

        // Stands in for a row ticked back when the document was still deferrable.
        AdmissionApplication::sole()->documents()->create(['doc_key' => 'psa', 'to_follow' => true]);

        $response = $this->withSession($this->identity())
            ->postJson('/apply-now/step', ['step' => 0])
            ->assertOk();

        $psa = collect($response->json('application.documents'))->firstWhere('key', 'psa');

        $this->assertFalse($psa['to_follow'], 'a stale deferral must not strand the applicant');
    }

    public function test_only_the_report_card_and_good_moral_may_be_deferred(): void
    {
        config(['mmsc.admission.documents.good_moral_for' => ['transferee', 'shs']]);

        $senior = new AdmissionApplication([
            'grade_level' => 'shs',
            'applicant_type' => 'new',
            'voucher_status' => 'yes',
            'voucher_type' => 'Public JHS Graduate',
        ]);

        $deferrable = collect($senior->documentChecklist())
            ->where('allow_to_follow', true)
            ->pluck('key')
            ->all();

        $this->assertSame(['sf9', 'moral'], $deferrable);
    }

    public function test_oversized_uploads_are_rejected(): void
    {
        Storage::fake('local');

        $this->withSession($this->identity())
            ->postJson('/apply-now/step', ['step' => 0, 'grade_level' => 'elem', 'applicant_type' => 'new'])
            ->assertOk();

        $this->withSession($this->identity())
            ->postJson('/apply-now/documents', [
                'doc_key' => 'psa',
                'file' => UploadedFile::fake()->create('psa.pdf', 6000, 'application/pdf'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');
    }

    public function test_full_happy_path_submits_and_allocates_a_reference_code(): void
    {
        Storage::fake('local');

        $this->completeDraft();

        $this->withSession($this->identity())
            ->postJson('/apply-now/submit', ['consent' => true])
            ->assertOk()
            ->assertJsonPath('application.status', 'submitted');

        $application = AdmissionApplication::sole();

        $this->assertNotNull($application->submitted_at);
        $this->assertNotNull($application->consent_at);
        $this->assertMatchesRegularExpression('/^MMSC-\d{4}-\d{5}$/', $application->reference_code);
        $this->assertSame('Juan Dela Cruz', $application->full_name);
    }

    public function test_online_google_applicant_can_submit_without_a_guardian_email(): void
    {
        Storage::fake('local');

        $this->completeDraft();
        AdmissionApplication::sole()->forceFill(['guardian_email' => null])->save();

        $this->withSession($this->identity())
            ->postJson('/apply-now/submit', ['consent' => true])
            ->assertOk()
            ->assertJsonPath('application.status', 'submitted');

        $this->assertNull(AdmissionApplication::sole()->guardian_email);
    }

    public function test_online_applicant_cannot_use_an_internal_placeholder_guardian_email(): void
    {
        $this->withSession($this->identity())->postJson('/apply-now/step', [
            'step' => 1,
            'guardian_email' => 'parent@MMSC.LOCAL',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('guardian_email');
    }

    public function test_a_submitted_application_can_no_longer_be_edited(): void
    {
        Storage::fake('local');

        $this->completeDraft();

        $this->withSession($this->identity())
            ->postJson('/apply-now/submit', ['consent' => true])
            ->assertOk();

        $this->withSession($this->identity())
            ->postJson('/apply-now/step', ['step' => 0, 'grade_level' => 'shs'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('application');

        $this->assertSame('elem', AdmissionApplication::sole()->grade_level);
    }

    public function test_missing_documents_block_submission(): void
    {
        Storage::fake('local');

        $this->completeDraft(withDocuments: false);

        $this->withSession($this->identity())
            ->postJson('/apply-now/submit', ['consent' => true])
            ->assertStatus(422)
            ->assertJsonValidationErrors('documents');
    }

    public function test_reference_codes_increment_per_applicant(): void
    {
        Storage::fake('local');

        $this->completeDraft();
        $this->withSession($this->identity())->postJson('/apply-now/submit', ['consent' => true])->assertOk();

        $second = ['admission_applicant' => ['google_id' => 'google-999', 'email' => 'other@gmail.com', 'name' => 'Other', 'avatar' => null]];
        $this->completeDraft(session: $second);
        $this->withSession($second)->postJson('/apply-now/submit', ['consent' => true])->assertOk();

        $codes = AdmissionApplication::orderBy('id')->pluck('reference_code')->all();

        $this->assertSame(1, (int) substr($codes[0], -5));
        $this->assertSame(2, (int) substr($codes[1], -5));
    }

    public function test_the_e_application_form_renders_the_applicants_answers(): void
    {
        Storage::fake('local');

        $this->completeDraft();

        $this->withSession($this->identity())
            ->postJson('/apply-now/submit', ['consent' => true])
            ->assertOk();

        $reference = AdmissionApplication::sole()->reference_code;

        $this->withSession($this->identity())
            ->get('/apply-now/e-application')
            ->assertOk()
            ->assertSee('MY MESSIAH SCHOOL OF CAVITE, INC.')
            ->assertSee($reference)
            ->assertSee('Dela Cruz')          // last name, on its own ruled line
            ->assertSee('Juan')
            ->assertSee('March 14, 2018')     // birthday, formatted for print
            ->assertSee('123 Mabini St., San Isidro, Dasmariñas, Cavite')
            ->assertSee('0917 123 4567')      // guardian contact, re-spaced
            ->assertSee('Little Learners Academy'); // new student -> "school graduated"
    }

    public function test_the_e_application_downloads_as_a_pdf_named_after_the_reference_code(): void
    {
        Storage::fake('local');

        $this->completeDraft();
        $this->withSession($this->identity())->postJson('/apply-now/submit', ['consent' => true])->assertOk();

        $reference = AdmissionApplication::sole()->reference_code;

        // Chromium itself is exercised separately; here we only pin the contract.
        $this->mock(PdfRenderer::class)
            ->shouldReceive('render')
            ->once()
            ->andReturn('%PDF-1.4 stub');

        $this->withSession($this->identity())
            ->get('/apply-now/e-application/download')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename="'.$reference.'.pdf"');
    }

    public function test_the_download_falls_back_to_the_print_page_without_chromium(): void
    {
        $this->withSession($this->identity())
            ->postJson('/apply-now/step', ['step' => 0, 'grade_level' => 'elem', 'applicant_type' => 'new'])
            ->assertOk();

        $this->mock(PdfRenderer::class)
            ->shouldReceive('render')
            ->once()
            ->andReturnNull();

        $this->withSession($this->identity())
            ->get('/apply-now/e-application/download')
            ->assertRedirect(route('admission.e-application'));
    }

    public function test_senior_high_prints_its_track_and_strand_under_the_grade_level(): void
    {
        $this->withSession($this->identity())->postJson('/apply-now/step', [
            'step' => 0,
            'grade_level' => 'shs',
            'shs_track' => 'academic',
            'shs_strand' => 'stem',
            'applicant_type' => 'new',
        ])->assertOk();

        $this->withSession($this->identity())
            ->get('/apply-now/e-application')
            ->assertOk()
            ->assertSee('Senior High School (Grade 11)')
            // The strand's short code only — its full title would wrap the box.
            ->assertSee('Academic Strand — STEM');
    }

    public function test_the_e_application_form_is_private_to_its_applicant(): void
    {
        // A page request, so the guard redirects to sign-in rather than 401-ing.
        $this->get('/apply-now/e-application')->assertRedirect(route('apply.now'));

        // Signed in, but with no application started yet.
        $stranger = ['admission_applicant' => ['google_id' => 'google-999', 'email' => 'other@gmail.com', 'name' => 'Other', 'avatar' => null]];

        $this->withSession($stranger)->get('/apply-now/e-application')->assertStatus(404);
    }

    /**
     * Drive an application up to the point where only submission remains.
     *
     * @param  array<string, mixed>|null  $session
     */
    private function completeDraft(bool $withDocuments = true, ?array $session = null): void
    {
        $session ??= $this->identity();

        $this->withSession($session)->postJson('/apply-now/step', [
            'step' => 0,
            'grade_level' => 'elem',
            'applicant_type' => 'new',
            'prev_school_name' => 'Little Learners Academy',
            'prev_school_type' => 'Private',
            'school_year_completed' => 'SY 2024-2025',
            'lrn' => (string) ++self::$lrnSequence,
        ])->assertOk();

        $this->withSession($session)->postJson('/apply-now/step', [
            'step' => 1,
            'first_name' => 'Juan',
            'no_middle_name' => true,
            'last_name' => 'Dela Cruz',
            'date_of_birth' => '2018-03-14',
            'gender' => 'Male',
            'place_of_birth' => 'Dasmariñas, Cavite',
            'nationality' => 'Filipino',
            'address_street' => '123 Mabini St.',
            'address_barangay' => 'San Isidro',
            'address_city' => 'Dasmariñas',
            'address_province' => 'Cavite',
            'guardian_name' => 'Maria Santos',
            'guardian_relation' => 'Mother',
            'guardian_email' => 'maria.santos@gmail.com',
            'guardian_mobile' => '0917 123 4567',
        ])->assertOk();

        if ($withDocuments) {
            foreach (['psa', 'photo', 'sf9'] as $key) {
                $this->withSession($session)->postJson('/apply-now/documents', [
                    'doc_key' => $key,
                    'file' => UploadedFile::fake()->create("{$key}.pdf", 200, 'application/pdf'),
                ])->assertOk();
            }
        }
    }
}
