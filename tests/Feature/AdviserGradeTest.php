<?php

namespace Tests\Feature;

use App\Models\Section;
use App\Models\Student;
use App\Models\StudentSubjectGrade;
use App\Models\User;
use App\Support\AcademicTerm;
use App\Support\Curriculum;
use App\Support\GradeImportTemplate;
use App\Support\GradeSheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/**
 * Final subject grades, and the promotion decision they now carry.
 *
 * Four boundaries these tests exist to hold:
 *
 *  - THE GENERAL AVERAGE IS DERIVED AND CANNOT BE TYPED. Posting one does
 *    nothing, and a partial set of subjects produces no average at all rather
 *    than a plausible wrong one.
 *  - THE ACTION TAKEN IS SUGGESTED, NEVER DECIDED. The grades propose an
 *    outcome; the adviser confirms it, and has to say why when their choice
 *    contradicts whether the learner passed.
 *  - THIS IS NOT A GRADEBOOK. Nothing anywhere accepts a quiz, an activity, a
 *    component weight or an attendance figure.
 *  - THE IMPORT RE-VALIDATES AT COMMIT. The preview is advice; a learner whose
 *    card was submitted while the preview sat on screen is caught anyway.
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

    /** A Junior High section by default — one cycle a year, eight learning areas. */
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

    /** @return array<int, array{code: string, grade: float|null}> */
    private function gradeSet(Student $learner, float $value, ?string $term = null, int $failing = 0, ?int $only = null): array
    {
        $term ??= AcademicTerm::currentFor($learner->grade_level);
        $subjects = Curriculum::subjects($learner->grade_level, $learner->strand, $term);
        $rows = [];

        foreach ($subjects as $i => $subject) {
            if ($only !== null && $i >= $only) {
                break;
            }

            $rows[] = ['code' => $subject['code'], 'grade' => $i < $failing ? 70 : $value];
        }

        return $rows;
    }

    private function encode(User $adviser, Student $learner, array $grades, ?string $term = null)
    {
        return $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/grades", array_filter([
            'term' => $term,
            'grades' => $grades,
        ]));
    }

    /* ------------------------------------------------------------------
     | Access
     |----------------------------------------------------------------- */

    public function test_grade_encoding_is_closed_to_other_roles(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->actingAs($this->registrar())
            ->postJson("/adviser/learners/{$learner->id}/grades", ['grades' => []])
            ->assertForbidden();
    }

    public function test_an_adviser_cannot_encode_grades_for_another_advisers_learner(): void
    {
        $mine = $this->adviser();
        $this->section($mine);
        $theirs = $this->learner($this->section($this->adviser('other@mmsc.edu.ph')));

        $this->encode($mine, $theirs, $this->gradeSet($theirs, 90))->assertNotFound();
    }

    /* ------------------------------------------------------------------
     | The curriculum
     |----------------------------------------------------------------- */

    public function test_the_learning_areas_come_from_the_grade_level(): void
    {
        $junior = Curriculum::subjects('Grade 8', null, AcademicTerm::FULL_YEAR);
        $primary = Curriculum::subjects('Grade 2', null, AcademicTerm::FULL_YEAR);

        $this->assertContains('TLE', array_column($junior, 'code'));
        $this->assertNotContains('TLE', array_column($primary, 'code'));

        // Mother Tongue is a primary learning area and is not carried upward.
        $this->assertContains('MT', array_column($primary, 'code'));
        $this->assertNotContains('MT', array_column($junior, 'code'));
    }

    /** Senior High takes a different set each term, which is why the cycle is part of the key. */
    public function test_senior_high_takes_a_different_set_of_subjects_in_each_term(): void
    {
        $one = array_column(Curriculum::subjects('Grade 11', 'STEM', AcademicTerm::TERM_1), 'code');
        $two = array_column(Curriculum::subjects('Grade 11', 'STEM', AcademicTerm::TERM_2), 'code');

        $this->assertNotEmpty($one);
        $this->assertNotEmpty($two);
        $this->assertSame([], array_intersect($one, $two));
    }

    /** A legacy lowercase strand still resolves, same rule as Section::accepts(). */
    public function test_a_legacy_slug_strand_still_finds_its_curriculum(): void
    {
        config(['mmsc.curriculum.subjects.Grade 11.strands' => [
            'STEM' => ['term1' => [['code' => 'PRECALC', 'name' => 'Pre-Calculus']]],
        ]]);

        $codes = array_column(Curriculum::subjects('Grade 11', 'stem', AcademicTerm::TERM_1), 'code');

        $this->assertContains('PRECALC', $codes);
    }

    /**
     * A grade level nobody has set up is unconfigured, not empty.
     *
     * An empty subject list would make every learner at that grade instantly and
     * silently "fully encoded", with an average over nothing.
     */
    public function test_an_unconfigured_grade_level_says_so_rather_than_reading_as_finished(): void
    {
        config(['mmsc.curriculum.subjects' => []]);

        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $sheet = GradeSheet::for($learner);

        $this->assertFalse($sheet->isConfigured());
        $this->assertFalse($sheet->isComplete());
        $this->assertNull($sheet->generalAverage());
        $this->assertSame(GradeSheet::NOT_CONFIGURED, $sheet->readiness());
        $this->assertStringContainsString('mmsc.curriculum.subjects', $sheet->submissionIssues()[0]);
    }

    public function test_encoding_is_refused_where_no_learning_areas_are_configured(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        config(['mmsc.curriculum.subjects' => []]);

        $this->encode($adviser, $learner, [['code' => 'ENG', 'grade' => 90]])
            ->assertStatus(422)
            ->assertJsonValidationErrors('grades');
    }

    public function test_a_learning_area_outside_the_curriculum_is_refused(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $response = $this->encode($adviser, $learner, [['code' => 'ASTROPHYSICS', 'grade' => 90]])
            ->assertStatus(422)
            ->assertJsonValidationErrors('grades');

        $this->assertStringContainsString('ASTROPHYSICS', $response->json('errors.grades.0'));
        $this->assertSame(0, StudentSubjectGrade::count());
    }

    /* ------------------------------------------------------------------
     | Recording a rating
     |----------------------------------------------------------------- */

    public function test_a_final_rating_is_recorded_with_the_subject_name_it_was_awarded_under(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->encode($adviser, $learner, [['code' => 'MATH', 'grade' => 88.5]])->assertOk();

        $row = StudentSubjectGrade::where('subject_code', 'MATH')->firstOrFail();

        $this->assertSame('88.50', (string) $row->final_grade);
        $this->assertSame(AcademicTerm::FULL_YEAR, $row->term);
        $this->assertSame(StudentSubjectGrade::SOURCE_MANUAL, $row->source);
        $this->assertSame($adviser->id, $row->encoded_by);

        // Snapshotted, so renaming the learning area in config never restates
        // what an existing grade was awarded for.
        $this->assertSame('Mathematics', $row->subject_name);
    }

    public function test_re_encoding_a_learning_area_corrects_it_rather_than_adding_a_second_row(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->encode($adviser, $learner, [['code' => 'MATH', 'grade' => 80]])->assertOk();
        $this->encode($adviser, $learner, [['code' => 'MATH', 'grade' => 85]])->assertOk();

        $this->assertSame(1, StudentSubjectGrade::where('subject_code', 'MATH')->count());
        $this->assertSame('85.00', (string) StudentSubjectGrade::where('subject_code', 'MATH')->first()->final_grade);
    }

    public function test_a_rating_outside_the_permitted_range_is_refused(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        foreach ([12, 105, -4] as $value) {
            $this->encode($adviser, $learner, [['code' => 'MATH', 'grade' => $value]])
                ->assertStatus(422);
        }

        $this->assertSame(0, StudentSubjectGrade::count());
    }

    /** A blank is "not yet available", not a zero and not a failure. */
    public function test_a_blank_rating_leaves_the_learning_area_outstanding_rather_than_failing_it(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->encode($adviser, $learner, [['code' => 'MATH', 'grade' => null]])->assertOk();

        $sheet = GradeSheet::for($learner);

        $this->assertContains('Mathematics', $sheet->missing());
        $this->assertSame([], $sheet->failedSubjects());
    }

    /* ------------------------------------------------------------------
     | The general average, derived
     |----------------------------------------------------------------- */

    public function test_the_general_average_is_the_mean_of_the_final_ratings(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $subjects = Curriculum::subjects('Grade 8', null, AcademicTerm::FULL_YEAR);
        $grades = [];

        foreach ($subjects as $i => $subject) {
            $grades[] = ['code' => $subject['code'], 'grade' => $i === 0 ? 92 : 88];
        }

        $this->encode($adviser, $learner, $grades)->assertOk();

        $expected = round((92 + 88 * (count($subjects) - 1)) / count($subjects), 2);

        $this->assertSame($expected, GradeSheet::for($learner)->generalAverage());
    }

    /**
     * A PARTIAL AVERAGE IS NOT AN AVERAGE. Averaging the subjects that are in
     * produces a plausible number that is not the learner's general average —
     * and a plausible wrong number is the one that gets accepted without
     * anybody looking.
     */
    public function test_no_general_average_exists_until_every_learning_area_is_in(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->encode($adviser, $learner, $this->gradeSet($learner, 90, only: 3))->assertOk();

        $sheet = GradeSheet::for($learner);

        $this->assertFalse($sheet->isComplete());
        $this->assertNull($sheet->generalAverage());
        $this->assertCount(5, $sheet->missing());
        $this->assertSame(GradeSheet::INCOMPLETE, $sheet->readiness());
    }

    /** The one thing the adviser may no longer do. */
    public function test_a_general_average_posted_to_the_encoding_form_is_ignored(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->encode($adviser, $learner, $this->gradeSet($learner, 80))->assertOk();

        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/academics/draft", [
            'general_average' => 99,
            'eosy_result' => Student::EOSY_PROMOTED,
        ])->assertOk();

        // 80, from the grades. Not 99, from the request.
        $this->assertSame('80.00', (string) $learner->fresh()->load('reportCards')->reportCardFor()->general_average);
    }

    public function test_correcting_a_subject_grade_moves_the_general_average_on_the_card(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->encode($adviser, $learner, $this->gradeSet($learner, 80))->assertOk();
        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/academics/draft", [
            'eosy_result' => Student::EOSY_PROMOTED,
        ])->assertOk();

        $this->assertSame('80.00', (string) $learner->fresh()->load('reportCards')->reportCardFor()->general_average);

        // The card follows the marks with nothing else to press.
        $this->encode($adviser, $learner, $this->gradeSet($learner, 90))->assertOk();

        $this->assertSame('90.00', (string) $learner->fresh()->load('reportCards')->reportCardFor()->general_average);
    }

    /* ------------------------------------------------------------------
     | Deficiencies and the suggested outcome
     |----------------------------------------------------------------- */

    public function test_the_deficient_learning_areas_are_read_off_the_grades_not_typed(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->encode($adviser, $learner, $this->gradeSet($learner, 88, failing: 2))->assertOk();

        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/academics/draft", [
            'eosy_result' => Student::EOSY_CONDITIONALLY_PROMOTED,
            'back_subjects' => 'Something the adviser typed',
        ])->assertOk();

        $card = $learner->fresh()->load('reportCards')->reportCardFor();

        $this->assertStringContainsString('Filipino', $card->back_subjects);
        $this->assertStringNotContainsString('typed', $card->back_subjects);
    }

    public function test_a_clean_sheet_suggests_promoted_and_a_failed_area_suggests_conditional(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);

        $clean = $this->learner($section);
        $this->encode($adviser, $clean, $this->gradeSet($clean, 90))->assertOk();
        $this->assertSame(Student::EOSY_PROMOTED, GradeSheet::for($clean)->suggestedResult());

        $one = $this->learner($section);
        $this->encode($adviser, $one, $this->gradeSet($one, 90, failing: 1))->assertOk();
        $this->assertSame(Student::EOSY_CONDITIONALLY_PROMOTED, GradeSheet::for($one)->suggestedResult());
    }

    public function test_more_failures_than_the_configured_limit_suggests_retained(): void
    {
        config(['mmsc.curriculum.conditional_max_failed' => 2]);

        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->encode($adviser, $learner, $this->gradeSet($learner, 90, failing: 3))->assertOk();

        $sheet = GradeSheet::for($learner);

        $this->assertSame(Student::EOSY_RETAINED, $sheet->suggestedResult());
        $this->assertStringContainsString('3 learning areas below 75', $sheet->suggestionNote());
    }

    /** At an exit grade, "Promoted" is the wrong word for what happened. */
    public function test_a_clean_sheet_at_an_exit_grade_suggests_completer(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser, ['grade_level' => 'Grade 10']);
        $learner = $this->learner($section);

        $this->encode($adviser, $learner, $this->gradeSet($learner, 91))->assertOk();

        $this->assertSame(Student::EOSY_COMPLETER, GradeSheet::for($learner)->suggestedResult());
    }

    public function test_no_outcome_is_suggested_while_the_cycle_is_incomplete(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->encode($adviser, $learner, $this->gradeSet($learner, 90, only: 2))->assertOk();

        $this->assertNull(GradeSheet::for($learner)->suggestedResult());
        $this->assertNull(GradeSheet::for($learner)->suggestionNote());
    }

    /* ------------------------------------------------------------------
     | Submission
     |----------------------------------------------------------------- */

    public function test_submission_is_refused_while_a_learning_area_has_no_rating(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->encode($adviser, $learner, $this->gradeSet($learner, 90, only: 7))->assertOk();

        $response = $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/academics/submit", [
                'eosy_result' => Student::EOSY_PROMOTED,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('card');

        // Names the learning area rather than saying an average is required —
        // the adviser cannot type one, so that instruction would be a dead end.
        $this->assertStringContainsString('MAPEH', $response->json('errors.card.0'));
    }

    /**
     * A departure is allowed, but it has to be said out loud.
     *
     * A school legitimately promotes a learner who made up a deficiency in
     * remediation this system never saw — the record simply must not contradict
     * the marks beneath it silently.
     */
    public function test_a_result_contradicting_the_grades_needs_a_reason(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->encode($adviser, $learner, $this->gradeSet($learner, 90, failing: 2))->assertOk();

        $response = $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/academics/submit", [
                'eosy_result' => Student::EOSY_PROMOTED,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('card');

        $this->assertStringContainsString('conditionally promoted', $response->json('errors.card.0'));

        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/academics/submit", [
                'eosy_result' => Student::EOSY_PROMOTED,
                'remarks' => 'Deficiencies made up in the school remediation programme, verified 12 June.',
            ])
            ->assertOk();
    }

    /**
     * Completer and Promoted are both "passed everything" and neither
     * contradicts the marks — demanding a justification there would train
     * advisers to type anything into the box to get past the dialog.
     */
    public function test_promoted_at_an_exit_grade_is_not_treated_as_a_contradiction(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser, ['grade_level' => 'Grade 10']));

        $this->encode($adviser, $learner, $this->gradeSet($learner, 91))->assertOk();

        $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/academics/submit", [
                'eosy_result' => Student::EOSY_PROMOTED,
            ])
            ->assertOk();
    }

    /** A deficient result over a clean sheet is the contradiction from the other side. */
    public function test_a_deficient_result_over_a_clean_sheet_is_refused(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->encode($adviser, $learner, $this->gradeSet($learner, 88))->assertOk();

        $response = $this->actingAs($adviser)
            ->postJson("/adviser/learners/{$learner->id}/academics/submit", [
                'eosy_result' => Student::EOSY_RETAINED,
                'remarks' => 'Attendance below the requirement.',
            ])
            ->assertStatus(422);

        $this->assertStringContainsString('below the passing mark', $response->json('errors.card.0'));
    }

    /* ------------------------------------------------------------------
     | The lock
     |----------------------------------------------------------------- */

    public function test_grades_can_no_longer_be_changed_once_the_card_is_submitted(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->encode($adviser, $learner, $this->gradeSet($learner, 90))->assertOk();
        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/academics/submit", [
            'eosy_result' => Student::EOSY_PROMOTED,
        ])->assertOk();

        $response = $this->encode($adviser, $learner, [['code' => 'MATH', 'grade' => 100]])
            ->assertStatus(422)
            ->assertJsonValidationErrors('grades');

        $this->assertStringContainsString('already been submitted', $response->json('errors.grades.0'));
        $this->assertSame('90.00', (string) StudentSubjectGrade::where('subject_code', 'MATH')->first()->final_grade);
    }

    /** Senior High's cycles lock independently — Term 2 is still open while Term 1 is in review. */
    public function test_locking_one_term_leaves_the_others_open(): void
    {
        config(['mmsc.academic_terms.current_term' => AcademicTerm::TERM_1]);

        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser, ['grade_level' => 'Grade 11', 'strand' => 'STEM']));

        $this->encode($adviser, $learner, $this->gradeSet($learner, 90, AcademicTerm::TERM_1), AcademicTerm::TERM_1)->assertOk();
        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/academics/submit", [
            'eosy_result' => Student::EOSY_PROMOTED,
        ])->assertOk();

        $this->encode($adviser, $learner, [['code' => 'ORALCOM', 'grade' => 95]], AcademicTerm::TERM_1)
            ->assertStatus(422);

        $this->encode($adviser, $learner, $this->gradeSet($learner, 93, AcademicTerm::TERM_2), AcademicTerm::TERM_2)
            ->assertOk();
    }

    public function test_a_term_a_learner_does_not_have_is_refused(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser)); // Grade 8

        $this->encode($adviser, $learner, [['code' => 'MATH', 'grade' => 90]], AcademicTerm::TERM_2)
            ->assertStatus(422)
            ->assertJsonValidationErrors('term');
    }

    /* ------------------------------------------------------------------
     | Nothing here is a gradebook
     |----------------------------------------------------------------- */

    /**
     * The module's boundary, asserted rather than only documented.
     *
     * MMSC's system records the final rating a subject teacher arrived at. The
     * classroom work behind it — quizzes, activities, attendance, component
     * weights — belongs to the teacher who did it, and no route or column here
     * may start collecting it.
     */
    public function test_no_route_or_column_collects_classroom_work(): void
    {
        foreach (['quiz', 'activity', 'attendance', 'assignment', 'component', 'weight', 'quarter'] as $word) {
            $this->assertEmpty(
                collect(app('router')->getRoutes())
                    ->map(fn ($r) => (string) $r->getName())
                    ->filter(fn (string $name) => str_contains($name, 'grade') && str_contains($name, $word))
                    ->all(),
                'A route mixes final-grade recording with '.$word.'.',
            );
        }

        $columns = Schema::getColumnListing('student_subject_grades');

        foreach (['quiz', 'activity', 'attendance', 'weight', 'quarter', 'component'] as $word) {
            foreach ($columns as $column) {
                $this->assertStringNotContainsString($word, $column);
            }
        }
    }

    /* ------------------------------------------------------------------
     | The template
     |----------------------------------------------------------------- */

    public function test_the_template_is_pre_filled_with_the_class_and_its_learning_areas(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $a = $this->learner($section, ['last_name' => 'Aquino', 'gender' => 'Male']);
        $b = $this->learner($section, ['last_name' => 'Bautista', 'gender' => 'Female']);

        $response = $this->actingAs($adviser)
            ->get("/adviser/sections/{$section->id}/grades/template")
            ->assertOk();

        $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        file_put_contents($path, $response->getContent());

        $sheet = IOFactory::load($path)->getActiveSheet();
        $grid = $sheet->toArray(null, true, false, false);
        @unlink($path);

        $header = $grid[GradeImportTemplateRow::HEADER];
        $this->assertSame('LRN', $header[0]);
        $this->assertContains('Mathematics', $header);
        $this->assertContains('MAPEH', $header);

        // The learners are already there, in DepEd's sequence, keyed by LRN —
        // nobody retypes forty names and twelve-digit numbers.
        $first = $grid[GradeImportTemplateRow::FIRST];
        $second = $grid[GradeImportTemplateRow::FIRST + 1];

        $this->assertSame((string) $a->lrn, (string) $first[0]);
        $this->assertSame((string) $b->lrn, (string) $second[0]);
        $this->assertStringContainsString('Aquino', (string) $first[1]);

        // ...and the grade cells are blank, which is the whole point.
        $this->assertNull($first[2]);
    }

    public function test_the_template_is_refused_where_no_learning_areas_are_configured(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);

        config(['mmsc.curriculum.subjects' => []]);

        $this->actingAs($adviser)
            ->getJson("/adviser/sections/{$section->id}/grades/template")
            ->assertStatus(422)
            ->assertJsonValidationErrors('template');
    }

    public function test_another_advisers_class_template_is_not_reachable(): void
    {
        $mine = $this->adviser();
        $theirs = $this->section($this->adviser('other@mmsc.edu.ph'));

        $this->actingAs($mine)->get("/adviser/sections/{$theirs->id}/grades/template")->assertNotFound();
    }

    /* ------------------------------------------------------------------
     | The import
     |----------------------------------------------------------------- */

    /**
     * @param  array<int, array<int, string>>  $rows
     *
     * Quoted properly rather than joined on commas: `Student::fullName()`
     * returns "Cruz, Juan", and a naive join would shift every grade one column
     * right — which is a bug in the fixture that would look like a bug in the
     * parser.
     */
    private function csv(array $header, array $rows): UploadedFile
    {
        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, $header);

        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }

        rewind($handle);
        $content = (string) stream_get_contents($handle);
        fclose($handle);

        return UploadedFile::fake()->createWithContent('grades.csv', $content);
    }

    public function test_a_preview_reports_what_would_happen_and_writes_nothing(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $learner = $this->learner($section);

        $file = $this->csv(
            ['LRN', 'Learner', 'Mathematics', 'English'],
            [[$learner->lrn, $learner->fullName(), '90', '85']],
        );

        $preview = $this->actingAs($adviser)
            ->post("/adviser/sections/{$section->id}/grades/preview", ['file' => $file])
            ->assertOk()
            ->json('preview');

        $this->assertSame(1, $preview['valid']);
        $this->assertSame(0, $preview['invalid']);
        $this->assertSame(2, $preview['grades']);

        // Nothing was written. The preview is advice.
        $this->assertSame(0, StudentSubjectGrade::count());
    }

    public function test_committing_writes_the_ratings_against_the_matching_learners(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $learner = $this->learner($section);

        $file = $this->csv(
            ['LRN', 'Learner', 'Mathematics', 'English'],
            [[$learner->lrn, $learner->fullName(), '90', '85']],
        );

        $this->actingAs($adviser)
            ->post("/adviser/sections/{$section->id}/grades/import", ['file' => $file])
            ->assertOk();

        $this->assertSame(2, StudentSubjectGrade::count());
        $this->assertSame(
            '90.00',
            (string) StudentSubjectGrade::where('subject_code', 'MATH')->first()->final_grade
        );
        $this->assertSame(
            StudentSubjectGrade::SOURCE_IMPORT,
            StudentSubjectGrade::where('subject_code', 'MATH')->first()->source
        );
    }

    /** Matching is on the learning area's own name or code, never on similarity. */
    public function test_a_column_matching_no_learning_area_is_named_rather_than_guessed_at(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $learner = $this->learner($section);

        $file = $this->csv(
            ['LRN', 'Learner', 'Mathematics II', 'MATH'],
            [[$learner->lrn, $learner->fullName(), '70', '95']],
        );

        $preview = $this->actingAs($adviser)
            ->post("/adviser/sections/{$section->id}/grades/preview", ['file' => $file])
            ->assertOk()
            ->json('preview');

        $this->assertContains('Mathematics II', $preview['unrecognised_columns']);

        // The column that *did* match is the one that counts, and the 70 that
        // nearly landed in Mathematics does not.
        $this->assertSame(1, $preview['grades']);
    }

    /** A partial sheet is legitimate, and is reported rather than refused. */
    public function test_learning_areas_absent_from_the_sheet_are_reported_not_refused(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $learner = $this->learner($section);

        $file = $this->csv(['LRN', 'Learner', 'Mathematics'], [[$learner->lrn, $learner->fullName(), '90']]);

        $preview = $this->actingAs($adviser)
            ->post("/adviser/sections/{$section->id}/grades/preview", ['file' => $file])
            ->assertOk()
            ->json('preview');

        $this->assertSame(1, $preview['valid']);
        $this->assertContains('English', $preview['missing_columns']);
    }

    public function test_an_lrn_belonging_to_nobody_in_the_class_is_reported(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $learner = $this->learner($section);

        $file = $this->csv(
            ['LRN', 'Learner', 'Mathematics'],
            [[$learner->lrn, $learner->fullName(), '90'], ['999999999999', 'Nobody At All', '88']],
        );

        $preview = $this->actingAs($adviser)
            ->post("/adviser/sections/{$section->id}/grades/preview", ['file' => $file])
            ->assertOk()
            ->json('preview');

        $this->assertSame(1, $preview['valid']);
        $this->assertSame(1, $preview['invalid']);
        $this->assertStringContainsString('999999999999', $preview['rows'][1]['issues'][0]);
    }

    public function test_a_non_numeric_rating_is_reported_against_its_own_learning_area(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $learner = $this->learner($section);

        $file = $this->csv(
            ['LRN', 'Learner', 'Mathematics'],
            [[$learner->lrn, $learner->fullName(), 'INC']],
        );

        $preview = $this->actingAs($adviser)
            ->post("/adviser/sections/{$section->id}/grades/preview", ['file' => $file])
            ->assertOk()
            ->json('preview');

        $this->assertSame(0, $preview['valid']);
        $this->assertStringContainsString('Mathematics', $preview['rows'][0]['issues'][0]);
        $this->assertStringContainsString('INC', $preview['rows'][0]['issues'][0]);
    }

    public function test_an_lrn_repeated_in_the_file_is_caught(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $learner = $this->learner($section);

        $file = $this->csv(
            ['LRN', 'Learner', 'Mathematics'],
            [[$learner->lrn, $learner->fullName(), '90'], [$learner->lrn, $learner->fullName(), '75']],
        );

        $preview = $this->actingAs($adviser)
            ->post("/adviser/sections/{$section->id}/grades/preview", ['file' => $file])
            ->assertOk()
            ->json('preview');

        $this->assertSame(1, $preview['valid']);
        $this->assertStringContainsString('more than once', $preview['rows'][1]['issues'][0]);
    }

    public function test_a_file_with_no_lrn_column_is_refused_outright(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);

        $file = $this->csv(['Name', 'Mathematics'], [['Juan Cruz', '90']]);

        $this->actingAs($adviser)
            ->post("/adviser/sections/{$section->id}/grades/preview", ['file' => $file], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');
    }

    /** The header block the template carries is skipped, not read as learners. */
    public function test_the_templates_own_header_rows_are_not_read_as_learners(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $learner = $this->learner($section);

        $lines = [
            'My Messiah School of Cavite,,',
            'FINAL GRADES,,',
            'S.Y. 2026-2027,,',
            ',,',
            ',,',
            'LRN,Learner,Mathematics',
            $learner->lrn.',"'.$learner->fullName().'",90',
        ];

        $file = UploadedFile::fake()->createWithContent('grades.csv', implode("\n", $lines));

        $preview = $this->actingAs($adviser)
            ->post("/adviser/sections/{$section->id}/grades/preview", ['file' => $file])
            ->assertOk()
            ->json('preview');

        $this->assertSame(1, $preview['total']);
        $this->assertSame(1, $preview['valid']);
    }

    /**
     * The preview is advice; the commit is the decision, and it asks the
     * database again rather than trusting what the preview computed.
     */
    public function test_a_card_submitted_after_the_preview_is_still_caught_at_commit(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $open = $this->learner($section);
        $closing = $this->learner($section);

        $rows = [
            [$open->lrn, $open->fullName(), '90'],
            [$closing->lrn, $closing->fullName(), '88'],
        ];

        $preview = $this->actingAs($adviser)
            ->post("/adviser/sections/{$section->id}/grades/preview", [
                'file' => $this->csv(['LRN', 'Learner', 'Mathematics'], $rows),
            ])
            ->assertOk()
            ->json('preview');

        $this->assertSame(2, $preview['valid']);

        // ...and now that learner's cycle closes while the preview sits on screen.
        $this->encode($adviser, $closing, $this->gradeSet($closing, 85))->assertOk();
        $this->actingAs($adviser)->postJson("/adviser/learners/{$closing->id}/academics/submit", [
            'eosy_result' => Student::EOSY_PROMOTED,
        ])->assertOk();

        $result = $this->actingAs($adviser)
            ->post("/adviser/sections/{$section->id}/grades/import", [
                'file' => $this->csv(['LRN', 'Learner', 'Mathematics'], $rows),
            ])
            ->assertOk()
            ->json('preview');

        $this->assertSame(1, $result['valid']);
        $this->assertSame(1, $result['invalid']);

        // The submitted learner's Mathematics rating is untouched at 85.
        $this->assertSame('85.00', (string) StudentSubjectGrade::query()
            ->where('student_id', $closing->id)->where('subject_code', 'MATH')->first()->final_grade);
    }

    public function test_an_import_of_nothing_usable_is_refused_rather_than_reported_as_done(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $this->learner($section);

        $file = $this->csv(['LRN', 'Learner', 'Mathematics'], [['999999999999', 'Nobody', '90']]);

        $this->actingAs($adviser)
            ->post("/adviser/sections/{$section->id}/grades/import", ['file' => $file], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');
    }

    public function test_an_import_updates_the_card_average_for_every_learner_it_touched(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $learner = $this->learner($section);

        // A card already exists, part-encoded by hand.
        $this->encode($adviser, $learner, $this->gradeSet($learner, 80, only: 7))->assertOk();
        $this->actingAs($adviser)->postJson("/adviser/learners/{$learner->id}/academics/draft", [
            'eosy_result' => Student::EOSY_PROMOTED,
        ])->assertOk();

        $this->assertNull($learner->fresh()->load('reportCards')->reportCardFor()->general_average);

        // The import supplies the last learning area, and the average appears.
        $file = $this->csv(['LRN', 'Learner', 'MAPEH'], [[$learner->lrn, $learner->fullName(), '80']]);

        $this->actingAs($adviser)
            ->post("/adviser/sections/{$section->id}/grades/import", ['file' => $file])
            ->assertOk();

        $this->assertSame('80.00', (string) $learner->fresh()->load('reportCards')->reportCardFor()->general_average);
    }

    /* ------------------------------------------------------------------
     | The portal payload
     |----------------------------------------------------------------- */

    public function test_the_portal_reports_promotion_readiness_off_the_grades(): void
    {
        $adviser = $this->adviser();
        $section = $this->section($adviser);
        $ready = $this->learner($section);
        $pending = $this->learner($section);

        $this->encode($adviser, $ready, $this->gradeSet($ready, 90))->assertOk();
        $this->encode($adviser, $pending, $this->gradeSet($pending, 90, only: 3))->assertOk();

        $stats = $this->actingAs($adviser)->get('/adviser')->viewData('portal')['stats'];

        $this->assertSame(1, $stats['grades_ready']);
        $this->assertSame(1, $stats['grades_pending']);
        $this->assertSame(50, $stats['grades_percent']);
    }

    public function test_the_roster_carries_each_learners_subject_grades_and_suggestion(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->encode($adviser, $learner, $this->gradeSet($learner, 92))->assertOk();

        $row = collect($this->actingAs($adviser)->get('/adviser')->viewData('portal')['roster'])
            ->firstWhere('id', $learner->id);

        $this->assertSame(8, $row['grades']['total']);
        $this->assertSame(8, $row['grades']['encoded']);
        $this->assertSame(92.0, $row['grades']['general_average']);
        $this->assertSame('Promoted', $row['grades']['suggested_label']);
        $this->assertTrue($row['grades']['complete']);
    }

    /** A learning area dropped from the curriculum keeps the grade it awarded. */
    public function test_a_retired_learning_area_keeps_its_grade_but_counts_toward_nothing(): void
    {
        $adviser = $this->adviser();
        $learner = $this->learner($this->section($adviser));

        $this->encode($adviser, $learner, $this->gradeSet($learner, 90))->assertOk();

        // The school drops TLE mid-year.
        config(['mmsc.curriculum.subject_sets.junior_high' => array_values(array_filter(
            config('mmsc.curriculum.subject_sets.junior_high'),
            fn (array $s) => $s['code'] !== 'TLE',
        ))]);

        $sheet = GradeSheet::for($learner);

        $this->assertSame(7, $sheet->total());
        $this->assertTrue($sheet->isComplete());
        $this->assertSame(90.0, $sheet->generalAverage());

        // The grade is still there, marked apart rather than deleted.
        $retired = collect($sheet->subjects())->firstWhere('retired', true);
        $this->assertSame('TLE', $retired['code']);
        $this->assertSame(90.0, $retired['grade']);
    }
}

/**
 * Where the downloaded template puts things, expressed once so the assertion
 * reads as a claim about the sheet rather than two magic numbers.
 */
final class GradeImportTemplateRow
{
    /** Zero-indexed, because `toArray()` is. */
    public const HEADER = GradeImportTemplate::FIRST_ROW - 2;

    public const FIRST = GradeImportTemplate::FIRST_ROW - 1;
}
