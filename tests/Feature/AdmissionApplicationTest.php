<?php

namespace Tests\Feature;

use App\Models\AdmissionApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdmissionApplicationTest extends TestCase
{
    use RefreshDatabase;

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
        $this->get('/apply-now')->assertOk()->assertSee('MMSC Online Admissions');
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
            ->assertJsonValidationErrors('lrn');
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

    public function test_document_checklist_follows_grade_level_and_applicant_type(): void
    {
        $elementary = new AdmissionApplication(['grade_level' => 'elem', 'applicant_type' => 'new']);
        $this->assertSame(['psa', 'photo'], collect($elementary->documentChecklist())->pluck('key')->all());

        $transferee = new AdmissionApplication(['grade_level' => 'elem', 'applicant_type' => 'transferee']);
        $this->assertSame(['psa', 'photo', 'moral', 'form137'], collect($transferee->documentChecklist())->pluck('key')->all());

        $senior = new AdmissionApplication(['grade_level' => 'shs', 'applicant_type' => 'new']);
        $this->assertSame(['psa', 'moral', 'photo', 'voucher'], collect($senior->documentChecklist())->pluck('key')->all());
    }

    public function test_a_document_outside_the_checklist_is_rejected(): void
    {
        Storage::fake('local');

        $this->withSession($this->identity())
            ->postJson('/apply-now/step', ['step' => 0, 'grade_level' => 'elem', 'applicant_type' => 'new'])
            ->assertOk();

        // Elementary applicants never owe Form 137.
        $this->withSession($this->identity())
            ->postJson('/apply-now/documents', [
                'doc_key' => 'form137',
                'file' => UploadedFile::fake()->create('sf10.pdf', 100, 'application/pdf'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('doc_key');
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
            'school_year_completed' => 'SY 2024–2025',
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
            foreach (['psa', 'photo'] as $key) {
                $this->withSession($session)->postJson('/apply-now/documents', [
                    'doc_key' => $key,
                    'file' => UploadedFile::fake()->create("{$key}.pdf", 200, 'application/pdf'),
                ])->assertOk();
            }
        }
    }
}
