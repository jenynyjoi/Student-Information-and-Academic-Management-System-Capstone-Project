<?php

namespace Tests\Feature;

use App\Models\Section;
use App\Models\Student;
use App\Models\StudentReportCard;
use App\Models\User;
use App\Support\AcademicTerm;
use App\Support\GradeImportTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/**
 * Term results, and the promotion decision they carry.
 *
 * MMSC has no Subject Teacher role: each subject teacher computes their own
 * final ratings off-system and reports a *term result* to the Class Adviser.
 * The general average is therefore the figure of record — typed or imported,
 * not derived — and there is no learning-area layer beneath it.
 *
 * Four boundaries these tests exist to hold:
 *
 *  - THE RANGE IS THE ONLY ARITHMETIC CHECK LEFT, so it matters more than it
 *    did. A mistyped 9 or 910 must never reach a permanent record.
 *  - THE ACTION TAKEN IS SUGGESTED, NEVER DECIDED. The average proposes an
 *    outcome; the adviser confirms it, and has to say why when their choice
 *    contradicts whether the learner passed.
 *  - A DEFICIENT RESULT MUST NAME WHAT IS DEFICIENT. Nothing can read this off
 *    failing marks any more, so the adviser states it and the card refuses a
 *    Conditionally Promoted or Retained learner who names nothing.
 *  - THIS IS NOT A GRADEBOOK. Nothing anywhere accepts a subject, a quiz, an
 *    activity, a component weight, an attendance figure or a quarter.
 */
class AdviserGradeTest extends TestCase
{
    use RefreshDatabase;

    private function adviser(string $email = 'adviser@mmsc.edu.ph'): User
    {
        return User::create([
            'name' => 'Ma. Lourdes Ramos', 'email' => $email,
            'password' => 'password', 'role' => 'adviser', 'status' => 'Active',
        ]);
    }

    private function registrar(): User
    {
        return User::create([
            'name' => 'Ma. Rosario Cruz', 'email' => 'registrar@mmsc.edu.ph',
            'password' => 'password', 'role' => 'registrar', 'status' => 'Active',
        ]);
    }

    /** A Junior High section by default — one cycle a year. */
    private function section(User $adviser, array $attributes = []): Section
    {
        static $n = 0;
        $n++;

        return Section::create(array_merge([
            'academic_year' => '2026-2027',
            'grade_level' => 'Grade 8',
            'strand' => null,
            'name' => 'Rizal '.chr(64 + $n),
            'adviser_id' => $adviser->id,
            'capacity' => 30,
            'is_finalized' => true,
            'finalized_at' => now(),
        ], $attributes));
    }

    private function learner(Section $section, array $attributes = []): Student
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
            'grade_level' => $section->grade_level,
            'strand' => $section->strand,
            'section_id' => $section->id,
            'enrollment_status' => Student::OFFICIALLY_ENROLLED,
            'student_status' => Student::ACTIVE,
        ], $attributes));
    }

    private function recordResult(User $adviser, Student $learner, ?float $average, ?string $term = null): TestResponse
    {
        return $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/grades", array_filter([
            'term' => $term,
            'general_average' => $average,
        ], fn ($v) => $v !== null));
    }

    private function cardOf(Student $learner, ?string $term = null): ?StudentReportCard
    {
        return StudentReportCard::query()
            ->where('student_id', $learner->id)
            ->where('term', $term ?? AcademicTerm::currentFor($learner->grade_level))
            ->first();
    }

    /* ==================================================================
     | Access
     |================================================================== */

    public function test_only_an_adviser_may_record_a_term_result(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->actingAs($this->registrar())
            ->postJson("/adviser/learners/{$learner->id}/grades", ['general_average' => 88])
            ->assertForbidden();
    }

    public function test_another_advisers_learner_is_unreachable(): void
    {
        $mine = $this->adviser();
        $theirs = $this->adviser('other@mmsc.edu.ph');
        $learner = $this->learner($this->section($theirs));

        $this->actingAs($mine)
            ->postJson("/adviser/learners/{$learner->id}/grades", ['general_average' => 88])
            ->assertNotFound();
    }

    /* ==================================================================
     | Recording the result
     |================================================================== */

    public function test_recording_an_average_creates_the_cycles_card(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->assertNull($this->cardOf($learner));

        $this->recordResult($adviser, $learner, 88.5)->assertOk();

        $card = $this->cardOf($learner);

        $this->assertNotNull($card);
        $this->assertSame('88.50', $card->general_average);
        $this->assertSame(StudentReportCard::DRAFT, $card->status);
    }

    public function test_an_out_of_range_average_is_refused(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->recordResult($adviser, $learner, 9)->assertStatus(422);
        $this->recordResult($adviser, $learner, 910)->assertStatus(422);

        $this->assertNull($this->cardOf($learner));
    }

    public function test_a_blank_average_clears_rather_than_scoring_zero(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->recordResult($adviser, $learner, 88)->assertOk();

        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/grades", ['general_average' => null])
            ->assertOk();

        // Null, never 0 — a cycle with no result is not a learner who scored
        // nothing, and the two must never render alike.
        $this->assertNull($this->cardOf($learner)->general_average);
    }

    public function test_re_recording_corrects_rather_than_duplicating(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->recordResult($adviser, $learner, 84)->assertOk();
        $this->recordResult($adviser, $learner, 87)->assertOk();

        $this->assertSame(1, StudentReportCard::where('student_id', $learner->id)->count());
        $this->assertSame('87.00', $this->cardOf($learner)->general_average);
    }

    public function test_a_term_the_learner_does_not_have_is_refused(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser)); // Grade 8 — full year only

        $this->recordResult($adviser, $learner, 88, 'term2')->assertStatus(422);
    }

    public function test_senior_high_records_each_of_its_three_terms_separately(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser, ['grade_level' => 'Grade 11', 'strand' => 'STEM']);
        $learner = $this->learner($section);

        foreach (['term1' => 88, 'term2' => 90, 'term3' => 92] as $term => $average) {
            $this->recordResult($adviser, $learner, $average, $term)->assertOk();
        }

        $this->assertSame(3, StudentReportCard::where('student_id', $learner->id)->count());
        $this->assertSame('88.00', $this->cardOf($learner, 'term1')->general_average);
        $this->assertSame('92.00', $this->cardOf($learner, 'term3')->general_average);
    }

    /* ==================================================================
     | The suggestion, and departing from it
     |================================================================== */

    public function test_a_passing_average_suggests_promoted(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->recordResult($adviser, $learner, 88)->assertOk();

        $card = $this->cardOf($learner);
        $card->setRelation('student', $learner);

        $this->assertSame(Student::EOSY_PROMOTED, $card->suggestedResult());
        $this->assertFalse($card->departsFromAverage());
    }

    public function test_a_below_passing_average_suggests_conditionally_promoted(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->recordResult($adviser, $learner, 72)->assertOk();

        $card = $this->cardOf($learner);
        $card->setRelation('student', $learner);

        $this->assertSame(Student::EOSY_CONDITIONALLY_PROMOTED, $card->suggestedResult());
    }

    public function test_a_passing_average_at_an_exit_grade_suggests_completer(): void
    {
        config(['mmsc.adviser.completer_grades' => ['Grade 12']]);

        $adviser = $this->adviser();
        $section = $this->section($adviser, ['grade_level' => 'Grade 12', 'strand' => 'STEM']);
        $learner = $this->learner($section);

        $this->recordResult($adviser, $learner, 90, 'term1')->assertOk();

        $card = $this->cardOf($learner, 'term1');
        $card->setRelation('student', $learner);

        $this->assertSame(Student::EOSY_COMPLETER, $card->suggestedResult());
    }

    /** No average, no suggestion — never a default guess. */
    public function test_no_average_produces_no_suggestion(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->recordResult($adviser, $learner, null)->assertOk();

        $card = $this->cardOf($learner);

        $this->assertNull($card?->suggestedResult());
        $this->assertFalse($card->departsFromAverage());
    }

    public function test_a_result_contradicting_the_average_needs_a_reason(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        // A clean pass recorded as Retained is a contradiction.
        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/academics/submit", [
            'general_average' => 91,
            'eosy_result' => Student::EOSY_RETAINED,
            'back_subjects' => 'Mathematics',
        ])->assertStatus(422);

        // With an explanation it goes through — a school legitimately departs.
        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/academics/submit", [
            'general_average' => 91,
            'eosy_result' => Student::EOSY_RETAINED,
            'back_subjects' => 'Mathematics',
            'remarks' => 'Retained on the parents\' request after prolonged absence.',
        ])->assertOk();

        $this->assertSame(StudentReportCard::FOR_REVIEW, $this->cardOf($learner)->status);
    }

    /** Promoted and Completer at an exit grade are both true — not a departure. */
    public function test_promoted_at_an_exit_grade_is_not_treated_as_a_contradiction(): void
    {
        config(['mmsc.adviser.completer_grades' => ['Grade 12']]);

        $adviser = $this->adviser();
        $section = $this->section($adviser, ['grade_level' => 'Grade 12', 'strand' => 'STEM']);
        $learner = $this->learner($section);

        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/academics/submit", [
            'term' => 'term1',
            'general_average' => 90,
            'eosy_result' => Student::EOSY_PROMOTED,
        ])->assertOk();
    }

    /* ==================================================================
     | Submission gates
     |================================================================== */

    public function test_submission_is_refused_with_no_average(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/academics/submit", [
            'eosy_result' => Student::EOSY_PROMOTED,
        ])->assertStatus(422);
    }

    public function test_submission_is_refused_with_no_action_taken(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/academics/submit", [
            'general_average' => 88,
        ])->assertStatus(422);
    }

    /**
     * The system can no longer read deficiencies off failing marks, so the
     * adviser names them — and must, because "Conditionally Promoted" with
     * nothing named tells the receiving school nothing it can act on.
     */
    public function test_a_deficient_result_must_name_the_learning_areas(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/academics/submit", [
            'general_average' => 72,
            'eosy_result' => Student::EOSY_CONDITIONALLY_PROMOTED,
        ])->assertStatus(422);

        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/academics/submit", [
            'general_average' => 72,
            'eosy_result' => Student::EOSY_CONDITIONALLY_PROMOTED,
            'back_subjects' => 'Mathematics, Science',
        ])->assertOk();

        $this->assertSame('Mathematics, Science', $this->cardOf($learner)->back_subjects);
    }

    /** A learner promoted outright carries no deficiency list. */
    public function test_promoting_outright_clears_any_named_deficiency(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/academics/draft", [
            'general_average' => 72,
            'eosy_result' => Student::EOSY_CONDITIONALLY_PROMOTED,
            'back_subjects' => 'Mathematics',
        ])->assertOk();

        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/academics/draft", [
            'general_average' => 88,
            'eosy_result' => Student::EOSY_PROMOTED,
        ])->assertOk();

        $this->assertNull($this->cardOf($learner)->back_subjects);
    }

    public function test_a_submitted_card_locks_the_result(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/academics/submit", [
            'general_average' => 88,
            'eosy_result' => Student::EOSY_PROMOTED,
        ])->assertOk();

        $this->recordResult($adviser, $learner, 95)->assertStatus(422);

        $this->assertSame('88.00', $this->cardOf($learner)->general_average);
    }

    public function test_one_terms_lock_leaves_the_others_open(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser, ['grade_level' => 'Grade 11', 'strand' => 'STEM']);
        $learner = $this->learner($section);

        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/academics/submit", [
            'term' => 'term1',
            'general_average' => 88,
            'eosy_result' => Student::EOSY_PROMOTED,
        ])->assertOk();

        $this->recordResult($adviser, $learner, 95, 'term1')->assertStatus(422);
        $this->recordResult($adviser, $learner, 91, 'term2')->assertOk();
    }

    /* ==================================================================
     | Not a gradebook
     |================================================================== */

    public function test_no_route_or_column_collects_subject_level_detail(): void
    {
        $banned = ['subject', 'quiz', 'activity', 'attendance', 'component', 'weight', 'quarter', 'semester'];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            $name = strtolower((string) $route->getName());

            if (! str_starts_with($name, 'adviser.')) {
                continue;
            }

            foreach ($banned as $word) {
                $this->assertStringNotContainsString($word, $name, "Route {$name} reintroduces {$word}.");
            }
        }

        // And the table that held the learning-area layer is gone.
        $this->assertFalse(Schema::hasTable('student_subject_grades'));

        foreach (Schema::getColumnListing('student_report_cards') as $column) {
            foreach (['quiz', 'activity', 'attendance', 'component', 'weight', 'quarter'] as $word) {
                $this->assertStringNotContainsString($word, strtolower($column));
            }
        }
    }

    /* ==================================================================
     | Import
     |================================================================== */

    /** @param array<int, array{lrn: string, average: string, remarks?: string}> $rows */
    private function sheet(array $rows, string $term = 'Full School Year'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'results').'.csv';
        $handle = fopen($path, 'w');

        fputcsv($handle, ['LRN', 'Learner', 'Term', 'General Average', 'Remarks']);

        foreach ($rows as $row) {
            fputcsv($handle, [
                $row['lrn'],
                'Ignored — matched on LRN',
                $term,
                $row['average'],
                $row['remarks'] ?? '',
            ]);
        }

        fclose($handle);

        return new UploadedFile($path, 'results.csv', 'text/csv', null, true);
    }

    public function test_the_template_is_pre_filled_with_the_class(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $a = $this->learner($section, ['first_name' => 'Ana', 'gender' => 'Female']);
        $b = $this->learner($section, ['first_name' => 'Ben', 'gender' => 'Male']);

        [$bytes] = GradeImportTemplate::csv($section, AcademicTerm::FULL_YEAR);

        // DepEd's sequence — males first, then females.
        $this->assertMatchesRegularExpression(
            '/'.preg_quote($b->lrn, '/').'.*'.preg_quote($a->lrn, '/').'/s',
            $bytes,
        );

        // The average column ships blank; the adviser fills it in.
        $this->assertStringContainsString('General Average', $bytes);
    }

    public function test_the_workbook_template_carries_the_five_columns(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $this->learner($section);

        [$bytes] = GradeImportTemplate::workbook($section, AcademicTerm::FULL_YEAR);

        $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        file_put_contents($path, $bytes);

        $sheet = IOFactory::createReaderForFile($path)->load($path)->getActiveSheet();
        $row = GradeImportTemplate::FIRST_ROW - 1;

        $this->assertSame('LRN', $sheet->getCell(GradeImportTemplate::COL_LRN.$row)->getValue());
        $this->assertSame('General Average', $sheet->getCell(GradeImportTemplate::COL_AVERAGE.$row)->getValue());
        $this->assertSame('Remarks', $sheet->getCell(GradeImportTemplate::COL_REMARKS.$row)->getValue());

        // And the average cell itself is blank — nothing is pre-supplied.
        $this->assertNull($sheet->getCell(GradeImportTemplate::COL_AVERAGE.GradeImportTemplate::FIRST_ROW)->getValue());
    }

    public function test_the_preview_reports_what_would_happen_and_writes_nothing(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $learner = $this->learner($section);

        $response = $this->actingAs($adviser)->withHeaders(['Accept' => 'application/json'])->post(
            "/adviser/sections/{$section->id}/grades/preview",
            ['file' => $this->sheet([['lrn' => $learner->lrn, 'average' => '88.5']])],
        )->assertOk();

        $this->assertSame(1, $response->json('preview.valid'));
        $this->assertSame(0, $response->json('preview.invalid'));

        // Advice only.
        $this->assertNull($this->cardOf($learner));
    }

    public function test_committing_writes_the_results(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $a = $this->learner($section);
        $b = $this->learner($section);

        $this->actingAs($adviser)->withHeaders(['Accept' => 'application/json'])->post(
            "/adviser/sections/{$section->id}/grades/import",
            ['file' => $this->sheet([
                ['lrn' => $a->lrn, 'average' => '88.5', 'remarks' => 'Strong term'],
                ['lrn' => $b->lrn, 'average' => '74'],
            ])],
        )->assertOk();

        $this->assertSame('88.50', $this->cardOf($a)->general_average);
        $this->assertSame('Strong term', $this->cardOf($a)->remarks);
        $this->assertSame('74.00', $this->cardOf($b)->general_average);
    }

    public function test_an_unknown_lrn_is_reported_against_its_own_row(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $learner = $this->learner($section);

        $response = $this->actingAs($adviser)->withHeaders(['Accept' => 'application/json'])->post(
            "/adviser/sections/{$section->id}/grades/preview",
            ['file' => $this->sheet([
                ['lrn' => $learner->lrn, 'average' => '88'],
                ['lrn' => '999999999999', 'average' => '90'],
            ])],
        )->assertOk();

        $this->assertSame(1, $response->json('preview.valid'));
        $this->assertSame(1, $response->json('preview.invalid'));

        $bad = collect($response->json('preview.rows'))->firstWhere('valid', false);
        $this->assertStringContainsString('999999999999', $bad['issues'][0]);
    }

    public function test_a_non_numeric_average_is_reported(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $learner = $this->learner($section);

        $response = $this->actingAs($adviser)->withHeaders(['Accept' => 'application/json'])->post(
            "/adviser/sections/{$section->id}/grades/preview",
            ['file' => $this->sheet([['lrn' => $learner->lrn, 'average' => 'Very good']])],
        )->assertOk();

        $this->assertSame(0, $response->json('preview.valid'));
        $this->assertStringContainsString('not a number', $response->json('preview.rows.0.issues.0'));
    }

    public function test_an_out_of_range_average_is_reported_not_imported(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $learner = $this->learner($section);

        $response = $this->actingAs($adviser)->withHeaders(['Accept' => 'application/json'])->post(
            "/adviser/sections/{$section->id}/grades/preview",
            ['file' => $this->sheet([['lrn' => $learner->lrn, 'average' => '910']])],
        )->assertOk();

        $this->assertSame(0, $response->json('preview.valid'));
        $this->assertStringContainsString('outside the', $response->json('preview.rows.0.issues.0'));
    }

    public function test_a_blank_average_leaves_the_row_with_nothing_to_import(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $learner = $this->learner($section);

        $response = $this->actingAs($adviser)->withHeaders(['Accept' => 'application/json'])->post(
            "/adviser/sections/{$section->id}/grades/preview",
            ['file' => $this->sheet([['lrn' => $learner->lrn, 'average' => '']])],
        )->assertOk();

        $this->assertSame(0, $response->json('preview.valid'));
    }

    public function test_a_repeated_lrn_is_caught(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $learner = $this->learner($section);

        $response = $this->actingAs($adviser)->withHeaders(['Accept' => 'application/json'])->post(
            "/adviser/sections/{$section->id}/grades/preview",
            ['file' => $this->sheet([
                ['lrn' => $learner->lrn, 'average' => '88'],
                ['lrn' => $learner->lrn, 'average' => '92'],
            ])],
        )->assertOk();

        $this->assertSame(1, $response->json('preview.invalid'));
    }

    public function test_a_file_with_no_lrn_column_is_refused(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $this->learner($section);

        $path = tempnam(sys_get_temp_dir(), 'bad').'.csv';
        file_put_contents($path, "Name,Average\nJuan,88\n");

        $this->actingAs($adviser)->withHeaders(['Accept' => 'application/json'])->post(
            "/adviser/sections/{$section->id}/grades/preview",
            ['file' => new UploadedFile($path, 'bad.csv', 'text/csv', null, true)],
        )->assertStatus(422);
    }

    public function test_a_file_with_no_average_column_is_refused(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $this->learner($section);

        $path = tempnam(sys_get_temp_dir(), 'bad').'.csv';
        file_put_contents($path, "LRN,Learner\n107338290001,Juan\n");

        $this->actingAs($adviser)->withHeaders(['Accept' => 'application/json'])->post(
            "/adviser/sections/{$section->id}/grades/preview",
            ['file' => new UploadedFile($path, 'bad.csv', 'text/csv', null, true)],
        )->assertStatus(422);
    }

    /**
     * The Term column is checked but never obeyed: a sheet naming another cycle
     * is very likely the wrong download, and saying so beats quietly filing
     * Term 1 marks under Term 2.
     */
    public function test_a_mismatched_term_column_is_reported_but_not_obeyed(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser, ['grade_level' => 'Grade 11', 'strand' => 'STEM']);
        $learner = $this->learner($section);

        $response = $this->actingAs($adviser)->withHeaders(['Accept' => 'application/json'])->post(
            "/adviser/sections/{$section->id}/grades/preview?term=term1",
            ['file' => $this->sheet([['lrn' => $learner->lrn, 'average' => '88']], 'Term 3')],
        )->assertOk();

        $this->assertSame(1, $response->json('preview.valid'));
        $this->assertNotEmpty($response->json('preview.rows.0.notes'));
        $this->assertSame('term1', $response->json('preview.term'));
    }

    public function test_a_card_submitted_after_the_preview_is_still_caught_at_commit(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $learner = $this->learner($section);

        $file = $this->sheet([['lrn' => $learner->lrn, 'average' => '88']]);

        $this->actingAs($adviser)->withHeaders(['Accept' => 'application/json'])->post(
            "/adviser/sections/{$section->id}/grades/preview",
            ['file' => $file],
        )->assertOk();

        // Submitted while the preview sat on screen.
        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/academics/submit", [
            'general_average' => 95,
            'eosy_result' => Student::EOSY_PROMOTED,
        ])->assertOk();

        $this->actingAs($adviser)->withHeaders(['Accept' => 'application/json'])->post(
            "/adviser/sections/{$section->id}/grades/import",
            ['file' => $this->sheet([['lrn' => $learner->lrn, 'average' => '88']])],
        )->assertStatus(422);

        // The submitted figure stands.
        $this->assertSame('95.00', $this->cardOf($learner)->general_average);
    }

    public function test_an_import_of_nothing_usable_is_refused(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $this->learner($section);

        $this->actingAs($adviser)->withHeaders(['Accept' => 'application/json'])->post(
            "/adviser/sections/{$section->id}/grades/import",
            ['file' => $this->sheet([['lrn' => '999999999999', 'average' => '88']])],
        )->assertStatus(422);
    }

    public function test_an_import_leaves_an_existing_remark_alone_when_the_column_is_blank(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $learner = $this->learner($section);

        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/grades", [
            'general_average' => 80,
            'remarks' => 'Typed by the adviser',
        ])->assertOk();

        $this->actingAs($adviser)->withHeaders(['Accept' => 'application/json'])->post(
            "/adviser/sections/{$section->id}/grades/import",
            ['file' => $this->sheet([['lrn' => $learner->lrn, 'average' => '88']])],
        )->assertOk();

        $card = $this->cardOf($learner);

        $this->assertSame('88.00', $card->general_average);
        $this->assertSame('Typed by the adviser', $card->remarks);
    }

    /* ==================================================================
     | The portal payload
     |================================================================== */

    public function test_the_portal_reports_readiness_off_the_recorded_results(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $a = $this->learner($section);
        $this->learner($section);

        $this->recordResult($adviser, $a, 88)->assertOk();

        $stats = $this->actingAs($adviser)->getJson('/adviser/sync')->assertOk()->json('portal.stats');

        $this->assertSame(1, $stats['grades_ready']);
        $this->assertSame(1, $stats['grades_pending']);
        $this->assertSame(50, $stats['grades_percent']);
    }

    public function test_the_roster_carries_each_learners_result_and_suggestion(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->recordResult($adviser, $learner, 88)->assertOk();

        $row = collect(
            $this->actingAs($adviser)->getJson('/adviser/sync')->json('portal.roster')
        )->firstWhere('id', $learner->id);

        // JSON renders 88.00 as the number 88; the value is what matters here,
        // not whether it decoded as int or float.
        $this->assertEquals(88.0, $row['report_card']['general_average']);
        $this->assertSame('Promoted', $row['report_card']['suggested_label']);
        $this->assertFalse($row['report_card']['departs']);
    }
}
