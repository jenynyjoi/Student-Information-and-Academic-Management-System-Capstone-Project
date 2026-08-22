<?php

namespace Tests\Feature;

use App\Models\Section;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Models\User;
use App\Support\RegistrarClearancePresenter;
use App\Support\SchoolHeadClearance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Registrar's consolidated clearance view.
 *
 * Three things these tests exist to protect:
 *
 *  - **Six preceding offices plus one final signatory** — never "seven
 *    departments". The two numbers come from one config list, so the Registrar's
 *    screen and the School Head's cannot disagree.
 *  - **This screen is monitoring, not a control panel.** No route under
 *    `registrar.*` writes another office's clearance row.
 *  - **A hold names the office and the reason**, so the Registrar can act on the
 *    row rather than opening every learner to find out who to chase.
 */
class RegistrarClearanceTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $name, string $email, string $role): User
    {
        return User::firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => 'password', 'role' => $role, 'status' => 'Active'],
        );
    }

    private function registrar(): User
    {
        return $this->staff('Ma. Rosario Cruz', 'registrar@mmsc.edu.ph', 'registrar');
    }

    private function learner(array $attributes = []): Student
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
            'grade_level' => 'Grade 10',
            'enrollment_status' => Student::OFFICIALLY_ENROLLED,
            'student_status' => Student::ACTIVE,
        ], $attributes));
    }

    private function sign(Student $student, string $office, string $status = StudentClearance::CLEARED, ?string $reason = null, ?User $by = null): void
    {
        StudentClearance::updateOrCreate(
            [
                'student_id' => $student->id,
                'academic_year' => $student->academic_year,
                'department' => $office,
            ],
            ['status' => $status, 'reason' => $reason, 'updated_by' => $by?->id],
        );

        $student->load('clearances');
    }

    private function signAllPreceding(Student $student): void
    {
        foreach (array_keys(SchoolHeadClearance::precedingOffices()) as $office) {
            $this->sign($student, $office);
        }
    }

    private function payload(): array
    {
        return RegistrarClearancePresenter::payload('2026-2027');
    }

    private function row(Student $student): array
    {
        return collect($this->payload()['rows'])->firstWhere('id', $student->id);
    }

    /* ------------------------------------------------------------------
     | Structure — six preceding offices plus a final signatory
     |------------------------------------------------------------------ */

    public function test_the_payload_separates_six_preceding_offices_from_the_final_signatory(): void
    {
        $p = $this->payload();

        $this->assertCount(6, $p['preceding']);
        $this->assertSame(6, $p['preceding_count']);
        $this->assertSame(7, $p['total_count']);

        $this->assertSame('school_head', $p['final']['key']);
        $this->assertSame('Final Sign-Off', $p['final']['note']);

        // The School Head must never appear among the six.
        $this->assertNotContains('school_head', collect($p['preceding'])->pluck('key')->all());
    }

    public function test_the_preceding_offices_are_the_expected_six_in_order(): void
    {
        $this->assertSame(
            ['accounting', 'registrar', 'canteen', 'guidance', 'library', 'adviser'],
            collect($this->payload()['preceding'])->pluck('key')->all(),
        );
    }

    public function test_the_school_head_card_is_flagged_separately_in_the_tally(): void
    {
        $this->learner();

        $tally = collect($this->payload()['tally']);

        $this->assertCount(6, $tally->where('final', false));
        $this->assertCount(1, $tally->where('final', true));
        $this->assertSame('school_head', $tally->firstWhere('final', true)['key']);
    }

    /* ------------------------------------------------------------------
     | Overall status
     |------------------------------------------------------------------ */

    public function test_a_fully_cleared_learner_reads_seven_of_seven_complete(): void
    {
        $student = $this->learner();
        $this->signAllPreceding($student);
        $this->sign($student, 'school_head');

        $row = $this->row($student);

        $this->assertSame('7 / 7 Complete', $row['progress_label']);
        $this->assertSame(RegistrarClearancePresenter::CLEARED, $row['state']);
        $this->assertSame(100, $row['percent']);
    }

    public function test_an_unanswered_office_reads_pending_not_on_hold(): void
    {
        $student = $this->learner();
        $this->sign($student, 'accounting');

        $row = $this->row($student);

        // Silence is not a hold. Telling the Registrar a learner is held when
        // nobody has looked sends a family to settle nothing.
        $this->assertSame(RegistrarClearancePresenter::PENDING, $row['state']);
        $this->assertSame([], $row['holds']);
        $this->assertNull($row['held_by']);
    }

    public function test_an_office_holding_makes_the_learner_on_hold(): void
    {
        $student = $this->learner();
        $this->sign($student, 'library', StudentClearance::UNCLEARED, 'Unreturned book');

        $this->assertSame(RegistrarClearancePresenter::ON_HOLD, $this->row($student)['state']);
    }

    public function test_readiness_for_the_school_head_is_reported_separately_from_being_cleared(): void
    {
        $student = $this->learner();
        $this->signAllPreceding($student);

        $row = $this->row($student);

        // Six cleared is *eligibility* for the seventh signature, not clearance.
        $this->assertTrue($row['ready_for_head']);
        $this->assertSame('6 / 6', $row['preceding_label']);
        $this->assertSame('6 / 7 Complete', $row['progress_label']);
        $this->assertSame(RegistrarClearancePresenter::PENDING, $row['state']);
    }

    public function test_the_stats_count_ready_learners_apart_from_cleared_ones(): void
    {
        $ready = $this->learner();
        $this->signAllPreceding($ready);

        $done = $this->learner();
        $this->signAllPreceding($done);
        $this->sign($done, 'school_head');

        $held = $this->learner();
        $this->sign($held, 'canteen', StudentClearance::UNCLEARED, 'Outstanding canteen balance: ₱250');

        $stats = $this->payload()['stats'];

        $this->assertSame(3, $stats['learners']);
        $this->assertSame(1, $stats['cleared']);
        $this->assertSame(1, $stats['on_hold']);
        $this->assertSame(1, $stats['ready_for_head']);
    }

    /* ------------------------------------------------------------------
     | Holds name the office and the reason
     |------------------------------------------------------------------ */

    public function test_a_hold_names_the_office_and_carries_its_reason_verbatim(): void
    {
        $student = $this->learner();
        $this->sign($student, 'accounting', StudentClearance::UNCLEARED, 'Outstanding balance');
        $this->sign($student, 'library', StudentClearance::UNCLEARED, 'Unreturned book');

        $row = $this->row($student);

        $this->assertSame(
            [
                ['label' => 'Accounting', 'reason' => 'Outstanding balance'],
                ['label' => 'Librarian', 'reason' => 'Unreturned book'],
            ],
            $row['holds'],
        );

        $this->assertSame('Accounting — Outstanding balance; Librarian — Unreturned book', $row['held_by']);
    }

    public function test_a_hold_with_no_recorded_reason_says_so_rather_than_showing_nothing(): void
    {
        $student = $this->learner();
        $this->sign($student, 'guidance', StudentClearance::UNCLEARED);

        $this->assertSame('On hold — no reason recorded', $this->row($student)['holds'][0]['reason']);
    }

    public function test_the_drawer_data_carries_status_reason_signatory_and_date_per_office(): void
    {
        $officer = $this->staff('Marilou Salas', 'library@mmsc.edu.ph', 'library');

        $student = $this->learner();
        $this->sign($student, 'library', StudentClearance::CLEARED, 'All materials returned', $officer);
        $this->sign($student, 'canteen', StudentClearance::UNCLEARED, 'Outstanding canteen balance: ₱250');

        $offices = collect($this->row($student)['offices']);

        $library = $offices->firstWhere('key', 'library');
        $this->assertTrue($library['cleared']);
        $this->assertSame('All materials returned', $library['remarks']);
        $this->assertSame('Marilou Salas', $library['signed_by']);
        $this->assertNotNull($library['signed_at']);

        $canteen = $offices->firstWhere('key', 'canteen');
        $this->assertTrue($canteen['held']);
        $this->assertSame('Outstanding canteen balance: ₱250', $canteen['reason']);
        $this->assertNull($canteen['signed_at']);
        $this->assertNull($canteen['signed_by']);

        $adviser = $offices->firstWhere('key', 'adviser');
        $this->assertFalse($adviser['cleared']);
        $this->assertFalse($adviser['held']);
    }

    /* ------------------------------------------------------------------
     | Monitoring only
     |------------------------------------------------------------------ */

    public function test_no_registrar_route_writes_another_offices_clearance(): void
    {
        $writers = collect(app('router')->getRoutes())
            ->filter(fn ($r) => str_starts_with((string) $r->getName(), 'registrar.'))
            ->filter(fn ($r) => ! in_array('GET', $r->methods(), true))
            ->map(fn ($r) => (string) $r->getName())
            ->filter(fn (string $n) => str_contains($n, 'clearance'));

        // The Registrar consolidates; each department signs its own row. The
        // only clearance-shaped Registrar action is completing a withdrawal
        // case, which is gated on every office having already signed.
        $this->assertTrue(
            $writers->isEmpty(),
            'A mutating registrar route touches clearance: '.$writers->implode(', ')
        );
    }

    public function test_the_clearance_sync_endpoint_is_read_only_and_matches_the_page(): void
    {
        $student = $this->learner();
        $this->sign($student, 'accounting');

        $response = $this->actingAs($this->registrar())->getJson('/registrar/sync/clearance');

        $response->assertOk();
        $this->assertEquals($this->payload(), $response->json());
    }

    public function test_the_matrix_is_closed_to_every_other_role(): void
    {
        $this->actingAs($this->staff('Marilou Salas', 'library@mmsc.edu.ph', 'library'))
            ->get('/registrar/sync/clearance')
            ->assertForbidden();
    }

    /* ------------------------------------------------------------------
     | Filters
     |------------------------------------------------------------------ */

    public function test_the_filters_offer_only_section_grade_and_strand(): void
    {
        $section = Section::create([
            'name' => 'A',
            'grade_level' => 'Grade 11',
            'strand' => 'STEM',
            'academic_year' => '2026-2027',
            'capacity' => 40,
            'is_finalized' => true,
        ]);

        $this->learner(['grade_level' => 'Grade 11', 'strand' => 'STEM', 'section_id' => $section->id]);
        $this->learner(['grade_level' => 'Grade 4']);

        $filters = $this->payload()['filters'];

        $this->assertSame(['sections', 'grade_levels', 'strands', 'shs_levels'], array_keys($filters));
        // The strand rides along in the section's own display name, so a
        // Senior High school running several strands per grade can still tell
        // its sections apart from this one filter list.
        $this->assertSame(['Grade 11 — A STEM'], $filters['sections']);
        $this->assertSame(['Grade 11', 'Grade 4'], $filters['grade_levels']);
        $this->assertSame(['STEM'], $filters['strands']);
    }

    public function test_a_strand_on_a_non_senior_high_learner_is_not_offered_as_a_filter(): void
    {
        // Defensive: a strand should never be set below Grade 11, but if data
        // migration leaves one behind it must not put a strand dropdown in front
        // of an Elementary roster.
        $this->learner(['grade_level' => 'Grade 5', 'strand' => 'STEM']);

        $this->assertSame([], $this->payload()['filters']['strands']);
    }

    /* ------------------------------------------------------------------
     | Cycle labelling — no quarters
     |------------------------------------------------------------------ */

    public function test_a_senior_high_row_names_its_term_and_no_row_names_a_quarter(): void
    {
        $senior = $this->learner(['grade_level' => 'Grade 11', 'strand' => 'STEM']);
        $junior = $this->learner(['grade_level' => 'Grade 8']);

        $this->assertStringContainsString('Term', $this->row($senior)['cycle']['cycle_label']);
        $this->assertStringContainsString('School Year', $this->row($junior)['cycle']['cycle_label']);

        foreach ($this->payload()['rows'] as $row) {
            $this->assertStringNotContainsStringIgnoringCase('quarter', $row['cycle']['cycle_label']);
        }
    }

    /* ------------------------------------------------------------------
     | The tally
     |------------------------------------------------------------------ */

    public function test_the_department_tally_counts_holds_apart_from_pending(): void
    {
        $a = $this->learner();
        $b = $this->learner();

        $this->sign($a, 'library');
        $this->sign($b, 'library', StudentClearance::UNCLEARED, 'Unreturned book');

        $library = collect($this->payload()['tally'])->firstWhere('key', 'library');

        $this->assertSame('1 / 2', $library['ratio']);
        $this->assertSame(1, $library['held']);
        $this->assertSame('1 on hold', $library['note']);
    }

    public function test_the_school_head_card_reports_how_many_are_waiting_on_it(): void
    {
        $ready = $this->learner();
        $this->signAllPreceding($ready);

        $this->learner();

        $head = collect($this->payload()['tally'])->firstWhere('final', true);

        $this->assertSame('1 awaiting the final signature', $head['note']);
    }

    public function test_an_empty_roster_produces_no_division_by_zero(): void
    {
        $p = $this->payload();

        $this->assertSame([], $p['rows']);
        $this->assertSame(0, $p['stats']['learners']);

        foreach ($p['tally'] as $office) {
            $this->assertSame(0, $office['percent']);
            $this->assertSame('0 / 0', $office['ratio']);
        }
    }

    /* ------------------------------------------------------------------
     | The page itself
     |------------------------------------------------------------------ */

    public function test_the_page_renders_the_matrix_from_real_rows(): void
    {
        $student = $this->learner();
        $this->sign($student, 'accounting', StudentClearance::UNCLEARED, 'Outstanding balance');

        // The page seeds the six-plus-one structure — it costs no query and
        // must never be momentarily wrong — and fetches the learners when the
        // tab is first opened.
        $seeded = $this->actingAs($this->registrar())
            ->get('/registrar')
            ->assertOk()
            ->viewData('clearanceRaw');

        $this->assertSame(6, $seeded['preceding_count']);
        $this->assertSame(7, $seeded['total_count']);
        $this->assertSame([], $seeded['rows']);

        $payload = $this->actingAs($this->registrar())
            ->getJson('/registrar/sync/clearance')
            ->assertOk()
            ->json();

        $this->assertSame(6, $payload['preceding_count']);
        $this->assertSame(7, $payload['total_count']);
        $this->assertSame($student->fullName(), $payload['rows'][0]['name']);
    }

    public function test_the_page_no_longer_invites_the_registrar_to_toggle_another_office(): void
    {
        $this->learner();

        $html = $this->actingAs($this->registrar())->get('/registrar')->getContent();

        $this->assertStringNotContainsString('click to toggle', $html);
        $this->assertStringContainsString('Six preceding offices · consolidated by the Registrar', $html);
        $this->assertStringContainsString('Final Sign-Off', $html);
    }
}
