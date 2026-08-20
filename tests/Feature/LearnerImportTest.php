<?php

namespace Tests\Feature;

use App\Models\AccountingCharge;
use App\Models\AdmissionAssessment;
use App\Models\AdmissionDocument;
use App\Models\AdmissionPayment;
use App\Models\AuditLog;
use App\Models\LearnerImport;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicRecord;
use App\Models\StudentClearance;
use App\Models\StudentReportCard;
use App\Models\User;
use App\Support\AdviserPortalPresenter;
use App\Support\LearnerImportParser;
use App\Support\LearnerImportSchema;
use App\Support\LearnerImportTemplate;
use App\Support\LearnerImportValidator;
use App\Support\RegistrarClearancePresenter;
use App\Support\SchoolHeadClearance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/**
 * Learner Batch Import.
 *
 * Four things these tests exist to protect, and they are all about the module
 * staying inside its own job:
 *
 *  - **Nothing is written before commit.** Upload reads and reports; a Registrar
 *    who abandons the preview has changed nothing.
 *  - **The import creates records, never transactions.** A checklist at Pending,
 *    an academic-record context with no result, and no fee, grade or clearance
 *    anywhere.
 *  - **A duplicate LRN is a decision, not a fault**, and never a second learner.
 *  - **Legacy migration does not restart anything** that already happened years
 *    before this system existed.
 */
class LearnerImportTest extends TestCase
{
    use RefreshDatabase;

    private function registrar(): User
    {
        return User::firstOrCreate(
            ['email' => 'registrar@mmsc.edu.ph'],
            ['name' => 'Ma. Rosario Cruz', 'password' => 'password', 'role' => 'registrar', 'status' => 'Active'],
        );
    }

    private function librarian(): User
    {
        return User::firstOrCreate(
            ['email' => 'library@mmsc.edu.ph'],
            ['name' => 'Marilou Salas', 'password' => 'password', 'role' => 'library', 'status' => 'Active'],
        );
    }

    private function section(array $attributes = []): Section
    {
        return Section::create(array_merge([
            'academic_year' => '2026-2027',
            'grade_level' => 'Grade 8',
            'name' => 'Rizal',
            'capacity' => 40,
            'is_finalized' => true,
            'finalized_at' => now(),
        ], $attributes));
    }

    /**
     * A filled-in DepEd K-10 register.
     *
     * Built from the real template the module hands out, so the tests exercise
     * the same coordinates a school's own file would.
     *
     * @param  array<int, array<string, string>>  $learners
     */
    private function k10File(array $learners): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'sf1_').'.xls';
        file_put_contents($path, LearnerImportTemplate::workbook('k10', [
            'grade_level' => 'Grade 8', 'section' => 'Rizal',
        ]));

        $book = IOFactory::load($path);
        $sheet = $book->getActiveSheet();
        $row = 10;

        foreach ($learners as $learner) {
            $sheet->setCellValueExplicit('B'.$row, $learner['lrn'] ?? '', DataType::TYPE_STRING);
            $sheet->setCellValue('C'.$row, $learner['name'] ?? '');
            $sheet->setCellValue('G'.$row, $learner['sex'] ?? 'M');
            $sheet->setCellValue('H'.$row, $learner['birth_date'] ?? '04/09/2012');
            $sheet->setCellValue('M'.$row, $learner['ip'] ?? '');
            $sheet->setCellValue('N'.$row, $learner['religion'] ?? '');
            $sheet->setCellValue('X'.$row, $learner['guardian'] ?? 'Reyes, Maria C.');
            $sheet->setCellValue('Y'.$row, 'Mother');
            $sheet->setCellValueExplicit('Z'.$row, $learner['mobile'] ?? '09171234567', DataType::TYPE_STRING);
            $row++;
        }

        IOFactory::createWriter($book, 'Xls')->save($path);

        return new UploadedFile($path, 'SF1-Grade8-Rizal.xls', null, null, true);
    }

    /**
     * A filled-in SF1-SHS register. Male block from row 11, female from 52.
     *
     * `$header` off produces a register with a blank term/track-and-strand
     * header — the case where the Registrar has supplied none either, which is
     * what the Senior High requirement actually guards against.
     */
    private function shsFile(array $male = [], array $female = [], bool $header = true): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'shs_').'.xlsx';
        // No section in the header on purpose: the controller falls back to
        // the register's own header when the request supplies none, and a
        // helper that injected a section no test created would fail every row
        // on a section that does not exist.
        file_put_contents($path, LearnerImportTemplate::workbook('shs', $header ? [
            'grade_level' => 'Grade 11',
            'term' => 'term1', 'track_strand' => 'ACADEMIC TRACK - SCIENCE TECHNOLOGY ENGINEERING AND MATHEMATICS',
        ] : []));

        $book = IOFactory::load($path);
        $sheet = $book->getActiveSheet();

        foreach ([[11, $male], [52, $female]] as [$start, $learners]) {
            $row = $start;

            foreach ($learners as $learner) {
                $sheet->setCellValueExplicit('A'.$row, $learner['lrn'], DataType::TYPE_STRING);
                $sheet->setCellValue('C'.$row, $learner['name']);
                $sheet->setCellValue('G'.$row, $learner['sex']);
                $sheet->setCellValue('H'.$row, $learner['birth_date'] ?? '02/14/2009');
                $row++;
            }
        }

        IOFactory::createWriter($book, 'Xlsx')->save($path);

        return new UploadedFile($path, 'SF1-SHS-STEM-A.xlsx', null, null, true);
    }

    /** @return array<string, mixed> */
    private function upload(UploadedFile $file, array $overrides = []): array
    {
        $response = $this->actingAs($this->registrar())->post('/registrar/import', array_merge([
            'file' => $file,
            'mode' => LearnerImport::NEW_INTAKE,
            'duplicate_policy' => LearnerImport::SKIP,
            'academic_year' => '2026-2027',
            'grade_level' => 'Grade 8',
            'section' => 'Rizal',
            'enrollment_status' => 'temporarily_enrolled',
        ], $overrides));

        $response->assertOk();

        return $response->json('result');
    }

    /* ------------------------------------------------------------------
     | Access and templates
     |------------------------------------------------------------------ */

    public function test_the_import_is_closed_to_every_other_role(): void
    {
        $this->actingAs($this->librarian())->get('/registrar/import/template/k10')->assertForbidden();
        $this->actingAs($this->librarian())->post('/registrar/import')->assertForbidden();
    }

    public function test_the_k10_template_is_depeds_own_register_with_the_school_header_filled_in(): void
    {
        config(['mmsc.school.name' => 'My Messiah School of Cavite', 'mmsc.school.deped_id' => '301234']);

        $response = $this->actingAs($this->registrar())
            ->get('/registrar/import/template/k10?grade_level=Grade+8&section=Rizal');

        $response->assertOk();
        $this->assertStringContainsString('.xls', $response->headers->get('content-disposition'));

        $path = tempnam(sys_get_temp_dir(), 'dl_').'.xls';
        file_put_contents($path, $response->getContent());

        $sheet = IOFactory::load($path)->getActiveSheet();

        // The real form, not a generated lookalike.
        $this->assertStringContainsString('School Form 1', (string) $sheet->getCell('A1')->getValue());
        $this->assertSame('My Messiah School of Cavite', $sheet->getCell('F6')->getValue());
        $this->assertSame('301234', $sheet->getCell('F4')->getValue());
        $this->assertSame('Grade 8', $sheet->getCell('U6')->getValue());
        $this->assertSame('Rizal', $sheet->getCell('X6')->getValue());
    }

    public function test_the_shs_template_carries_the_term_and_track_the_k10_one_does_not(): void
    {
        $response = $this->actingAs($this->registrar())->get(
            '/registrar/import/template/shs?grade_level=Grade+11&term=term1'
                .'&track_strand=ACADEMIC+TRACK+-+SCIENCE+TECHNOLOGY+ENGINEERING+AND+MATHEMATICS'
        );

        $response->assertOk();

        $path = tempnam(sys_get_temp_dir(), 'dl_').'.xlsx';
        file_put_contents($path, $response->getContent());

        $sheet = IOFactory::load($path)->getActiveSheet();

        $this->assertStringContainsStringIgnoringCase('senior high', (string) $sheet->getCell('A1')->getValue());
        $this->assertSame('Term 1', $sheet->getCell('F5')->getValue());

        // One cell, written the way MMSC writes it.
        $this->assertSame(
            'ACADEMIC TRACK - SCIENCE TECHNOLOGY ENGINEERING AND MATHEMATICS',
            $sheet->getCell('AC5')->getValue(),
        );
    }

    /**
     * Every header coordinate must be the anchor of a blank input cell.
     *
     * A round-trip test cannot catch this class of bug: writing to a cell that
     * sits *inside* a merged range and reading it back works perfectly, while
     * Excel shows nothing there and a human fills the anchor instead. That is
     * how `track_strand` came to point at `AB5` — inside the "Track and Strand"
     * label's own merge — so a Registrar who typed the track and strand into
     * the real register had it silently ignored.
     */
    public function test_every_header_coordinate_is_the_anchor_of_an_input_cell(): void
    {
        foreach ([LearnerImport::TEMPLATE_K10, LearnerImport::TEMPLATE_SHS] as $template) {
            $sheet = IOFactory::load(LearnerImportSchema::templatePath($template))->getActiveSheet();

            $merges = [];

            foreach ($sheet->getMergeCells() as $range) {
                foreach (Coordinate::extractAllCellReferencesInRange($range) as $cell) {
                    $merges[$cell] = explode(':', $range)[0];
                }
            }

            foreach (LearnerImportSchema::header($template) as $field => $cell) {
                if (isset($merges[$cell])) {
                    $this->assertSame(
                        $cell, $merges[$cell],
                        "{$template} header [{$field}] points at {$cell}, which is inside the merged range "
                            ."anchored at {$merges[$cell]}. Excel shows nothing there — use the anchor."
                    );
                }

                // A pristine register has labels, not values, so any cell we
                // intend to *fill* must start empty. A coordinate landing on a
                // printed label is pointing at the wrong half of the pair.
                $this->assertSame(
                    '', trim((string) $sheet->getCell($cell)->getValue()),
                    "{$template} header [{$field}] points at {$cell}, which already holds text in the blank "
                        .'register — that is a label, not the input beside it.'
                );
            }
        }
    }

    public function test_the_blank_shs_template_reads_as_no_learners(): void
    {
        // The file ships with 1…40 typed down the LRN column. Read naively that
        // is eighty learners with nothing but a number.
        $path = tempnam(sys_get_temp_dir(), 'blank_').'.xlsx';
        file_put_contents($path, LearnerImportTemplate::workbook('shs'));

        $this->assertSame([], LearnerImportParser::parse($path, 'blank.xlsx')['rows']);
    }

    public function test_an_unknown_template_key_is_a_404(): void
    {
        $this->actingAs($this->registrar())->get('/registrar/import/template/college')->assertNotFound();
    }

    /* ------------------------------------------------------------------
     | Parsing
     |------------------------------------------------------------------ */

    public function test_the_register_is_detected_rather_than_declared(): void
    {
        $this->section();

        // The Registrar's own form selection is never trusted — the file says
        // which register it is.
        $result = $this->upload($this->shsFile(
            male: [['lrn' => '136271090850', 'name' => 'Macaraeg, Lorenzo, B', 'sex' => 'M']],
        ), [
            'grade_level' => 'Grade 11', 'section' => null,
            'term' => 'term1', 'track_strand' => 'ACADEMIC TRACK - SCIENCE TECHNOLOGY ENGINEERING AND MATHEMATICS',
        ]);

        $this->assertSame(LearnerImport::TEMPLATE_SHS, $result['batch']['template']);
    }

    public function test_a_file_that_is_no_register_at_all_is_refused(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'junk_').'.csv';
        file_put_contents($path, "hello,world\n1,2\n");

        $this->actingAs($this->registrar())
            ->post('/registrar/import', [
                'file' => new UploadedFile($path, 'junk.csv', null, null, true),
                'mode' => LearnerImport::NEW_INTAKE,
                'duplicate_policy' => LearnerImport::SKIP,
                'academic_year' => '2026-2027',
            ])
            ->assertStatus(302);

        $this->assertSame(0, LearnerImport::count());
    }

    public function test_the_registers_single_name_cell_is_split_into_parts(): void
    {
        $this->section();

        $result = $this->upload($this->k10File([
            ['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan, Jr., Santos'],
        ]));

        $row = $result['rows'][0];

        $this->assertSame('Dela Cruz', $row['last_name']);
        $this->assertSame('Juan', $row['first_name']);
        $this->assertSame('Jr.', $row['suffix']);
        $this->assertSame('Santos', $row['middle_name']);
    }

    public function test_a_flat_csv_is_read_by_column_name(): void
    {
        $this->section();

        $csv = "LRN,Last Name,First Name,Sex,Birthdate,Grade Level,Section\n"
            ."136271090845,Dela Cruz,Juan,M,2012-04-09,Grade 8,Rizal\n";

        $path = tempnam(sys_get_temp_dir(), 'flat_').'.csv';
        file_put_contents($path, $csv);

        // "Birthdate" rather than "Birth Date" — a real export will differ on
        // spacing and case, and refusing over that helps nobody.
        $result = $this->upload(new UploadedFile($path, 'flat.csv', null, null, true));

        $this->assertSame(LearnerImport::TEMPLATE_K10, $result['batch']['template']);
        $this->assertSame(LearnerImportValidator::VALID, $result['rows'][0]['status']);
        $this->assertSame('2012-04-09', $result['rows'][0]['birth_date']);
    }

    /* ------------------------------------------------------------------
     | Validation
     |------------------------------------------------------------------ */

    public function test_an_lrn_must_be_exactly_twelve_digits(): void
    {
        $this->section();

        $result = $this->upload($this->k10File([
            ['lrn' => '12345678', 'name' => 'Short, Lrn'],
        ]));

        $row = $result['rows'][0];

        $this->assertSame(LearnerImportValidator::INVALID, $row['status']);
        $this->assertStringContainsString('exactly 12 digits', $row['errors'][0]['message']);
        $this->assertNotEmpty($row['errors'][0]['suggestion']);
    }

    public function test_a_missing_name_is_reported_rather_than_silently_dropped(): void
    {
        $this->section();

        $result = $this->upload($this->k10File([
            ['lrn' => '136271090845', 'name' => ''],
        ]));

        $this->assertCount(1, $result['rows']);
        $this->assertSame(LearnerImportValidator::INVALID, $result['rows'][0]['status']);
        $this->assertSame('(blank)', $result['rows'][0]['name']);
    }

    public function test_a_future_birth_date_is_refused(): void
    {
        $this->section();

        $result = $this->upload($this->k10File([
            ['lrn' => '136271090845', 'name' => 'Future, Baby', 'birth_date' => '01/01/2099'],
        ]));

        $this->assertStringContainsString('future', $result['rows'][0]['errors'][0]['message']);
    }

    public function test_a_grade_from_the_wrong_register_is_refused(): void
    {
        $result = $this->upload($this->k10File([
            ['lrn' => '136271090845', 'name' => 'Senior, Learner'],
        ]), ['grade_level' => 'Grade 11', 'section' => null]);

        $this->assertStringContainsString('Senior High grade', $result['rows'][0]['errors'][0]['message']);
    }

    public function test_senior_high_requires_a_term_and_a_track_and_strand(): void
    {
        $result = $this->upload($this->shsFile(
            male: [['lrn' => '136271090850', 'name' => 'Macaraeg, Lorenzo, B', 'sex' => 'M']],
            header: false,
        ), [
            'grade_level' => 'Grade 11', 'section' => null,
            'term' => null, 'track_strand' => null,
        ]);

        $errors = collect($result['rows'][0]['errors']);

        $this->assertContains('term', $errors->pluck('field')->all());

        // Track and strand are one field, and the error shows the exact shape it
        // wants rather than naming two things the Registrar never saw separately.
        $trackStrand = $errors->firstWhere('field', 'track_strand');

        $this->assertNotNull($trackStrand);
        $this->assertStringContainsString('Track - Strand', $trackStrand['message']);
        $this->assertStringContainsString(
            'ACADEMIC TRACK - SCIENCE TECHNOLOGY ENGINEERING AND MATHEMATICS',
            $trackStrand['suggestion'],
        );
    }

    /**
     * The Registrar filled the register's own "Track and Strand" cell and typed
     * nothing into the wizard.
     *
     * This is the path that was broken: the header coordinate pointed inside the
     * *label's* merge, so what the encoder typed into the input beside it was
     * never read, and every Senior High row failed with "needs both a track and
     * a strand" no matter what the form said.
     */
    public function test_a_register_that_carries_its_own_track_and_strand_needs_nothing_typed_in_the_wizard(): void
    {
        $result = $this->upload($this->shsFile(
            male: [['lrn' => '136271090850', 'name' => 'Macaraeg, Lorenzo, B', 'sex' => 'M']],
        ), [
            'grade_level' => 'Grade 11', 'section' => null,
            'term' => null, 'track_strand' => null,
        ]);

        $row = $result['rows'][0];

        $this->assertSame(LearnerImportValidator::VALID, $row['status']);
        $this->assertSame('ACADEMIC TRACK', $row['track']);
        $this->assertSame('SCIENCE TECHNOLOGY ENGINEERING AND MATHEMATICS', $row['strand']);
        $this->assertSame('term1', $row['term']);
    }

    public function test_the_sex_column_wins_over_the_block_it_sits_in(): void
    {
        $result = $this->upload($this->shsFile(
            female: [['lrn' => '136271090851', 'name' => 'Solis, Hannah Mae, B', 'sex' => 'M']],
        ), [
            'grade_level' => 'Grade 11', 'section' => null,
            'term' => 'term1', 'track_strand' => 'ACADEMIC TRACK - SCIENCE TECHNOLOGY ENGINEERING AND MATHEMATICS',
        ]);

        // SF1-SHS prints its learners in two blocks, but Sex is a single column
        // throughout the form. What the encoder typed there is what the learner
        // is — the block is not a second opinion to argue with.
        $this->assertSame(LearnerImportValidator::VALID, $result['rows'][0]['status']);
        $this->assertSame('Male', $result['rows'][0]['sex']);
    }

    public function test_a_blank_sex_column_falls_back_to_the_block_it_sits_in(): void
    {
        $result = $this->upload($this->shsFile(
            female: [['lrn' => '136271090851', 'name' => 'Solis, Hannah Mae, B', 'sex' => '']],
        ), [
            'grade_level' => 'Grade 11', 'section' => null,
            'term' => 'term1', 'track_strand' => 'ACADEMIC TRACK - SCIENCE TECHNOLOGY ENGINEERING AND MATHEMATICS',
        ]);

        // A register whose encoder left the column blank because the block
        // already said it is still readable.
        $this->assertSame('Female', $result['rows'][0]['sex']);
    }

    public function test_a_section_that_does_not_exist_is_refused(): void
    {
        $result = $this->upload($this->k10File([
            ['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan'],
        ]), ['section' => 'Bonifacio']);

        $this->assertStringContainsString('No section "Bonifacio"', $result['rows'][0]['errors'][0]['message']);
    }

    public function test_an_lrn_repeated_inside_the_file_is_caught(): void
    {
        $this->section();

        $result = $this->upload($this->k10File([
            ['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan'],
            ['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan'],
        ]));

        $this->assertSame(LearnerImportValidator::VALID, $result['rows'][0]['status']);
        $this->assertStringContainsString('more than once', $result['rows'][1]['errors'][0]['message']);
    }

    /* ------------------------------------------------------------------
     | Preview writes nothing
     |------------------------------------------------------------------ */

    public function test_uploading_creates_no_learner(): void
    {
        $this->section();

        $result = $this->upload($this->k10File([
            ['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan'],
        ]));

        $this->assertSame(0, Student::count());
        $this->assertSame(LearnerImport::VALIDATED, LearnerImport::first()->status);
        $this->assertSame(1, $result['batch']['counts']['uploaded']);
        $this->assertSame(0, $result['batch']['counts']['imported']);
    }

    public function test_the_four_counters_add_up(): void
    {
        $this->section();

        Student::create([
            'student_no' => '2026-00001', 'lrn' => '136271090846',
            'first_name' => 'Maria', 'last_name' => 'Reyes', 'gender' => 'Female',
            'academic_year' => '2026-2027', 'grade_level' => 'Grade 8',
            'enrollment_status' => Student::OFFICIALLY_ENROLLED, 'student_status' => Student::ACTIVE,
        ]);

        $result = $this->upload($this->k10File([
            ['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan'],
            ['lrn' => '136271090846', 'name' => 'Reyes, Maria'],
            ['lrn' => '1234', 'name' => 'Short, Lrn'],
        ]));

        $summary = collect($result['summary'])->keyBy('key');

        $this->assertSame(1, $summary['ready']['value']);
        $this->assertSame(1, $summary['duplicate']['value']);
        $this->assertSame(1, $summary['invalid']['value']);
        $this->assertSame(3, $summary['total']['value']);
    }

    public function test_discarding_a_batch_imports_nothing_and_removes_the_file(): void
    {
        $this->section();
        $this->upload($this->k10File([['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan']]));

        $batch = LearnerImport::first();

        $this->actingAs($this->registrar())->deleteJson('/registrar/import/'.$batch->id)->assertOk();

        $this->assertSame(LearnerImport::DISCARDED, $batch->fresh()->status);
        $this->assertSame(0, Student::count());
        $this->assertFalse(Storage::disk('local')->exists($batch->file_path));
    }

    /* ------------------------------------------------------------------
     | Commit
     |------------------------------------------------------------------ */

    /** @return array{0: LearnerImport, 1: array<string, mixed>} */
    private function commit(array $learners, array $overrides = [], array $body = []): array
    {
        $this->upload($this->k10File($learners), $overrides);

        $batch = LearnerImport::latest('id')->first();

        $response = $this->actingAs($this->registrar())
            ->postJson('/registrar/import/'.$batch->id.'/commit', $body);

        $response->assertOk();

        return [$batch->fresh(), $response->json()];
    }

    public function test_committing_creates_the_learner_and_their_enrollment(): void
    {
        $section = $this->section();

        [$batch] = $this->commit([
            ['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan, Santos', 'ip' => 'Aeta', 'religion' => 'Roman Catholic'],
        ]);

        $student = Student::first();

        $this->assertSame('136271090845', $student->lrn);
        $this->assertSame('Dela Cruz', $student->last_name);
        $this->assertSame('Santos', $student->middle_name);
        $this->assertSame('Male', $student->gender);
        $this->assertSame('2026-2027', $student->academic_year);
        $this->assertSame('Grade 8', $student->grade_level);
        $this->assertSame($section->id, $student->section_id);
        $this->assertSame(Student::TEMPORARILY_ENROLLED, $student->enrollment_status);
        $this->assertSame(Student::ACTIVE, $student->student_status);

        // The SF1 field the system did not carry before this module.
        $this->assertSame('Aeta', $student->ip_ethnic_group);

        $this->assertSame(LearnerImport::COMMITTED, $batch->status);
        $this->assertSame(1, $batch->rows_imported);
        $this->assertNotNull($batch->committed_at);
    }

    public function test_a_student_number_is_allocated_and_never_reissued(): void
    {
        $this->section();

        $this->commit([
            ['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan'],
            ['lrn' => '136271090846', 'name' => 'Reyes, Maria', 'sex' => 'F'],
        ]);

        $numbers = Student::orderBy('student_no')->pluck('student_no')->all();

        $this->assertSame(['2026-00001', '2026-00002'], $numbers);
    }

    public function test_the_enrollment_status_is_the_one_the_registrar_chose(): void
    {
        $this->section();

        $this->commit(
            [['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan']],
            ['enrollment_status' => 'officially_enrolled'],
        );

        // Never assumed: an SF1 register of an already-enrolled class is not a
        // feeder school's incoming list.
        $this->assertSame(Student::OFFICIALLY_ENROLLED, Student::first()->enrollment_status);
    }

    public function test_senior_high_carries_its_term_track_and_strand(): void
    {
        Section::create([
            'academic_year' => '2026-2027', 'grade_level' => 'Grade 11', 'strand' => 'STEM',
            'name' => 'STEM A', 'capacity' => 40, 'is_finalized' => true,
        ]);

        $this->upload($this->shsFile(
            male: [['lrn' => '136271090850', 'name' => 'Macaraeg, Lorenzo, B', 'sex' => 'M']],
        ), [
            'grade_level' => 'Grade 11', 'section' => 'STEM A',
            'term' => 'term1', 'track_strand' => 'ACADEMIC TRACK - SCIENCE TECHNOLOGY ENGINEERING AND MATHEMATICS',
        ]);

        $batch = LearnerImport::latest('id')->first();
        $this->actingAs($this->registrar())->postJson('/registrar/import/'.$batch->id.'/commit')->assertOk();

        $student = Student::first();

        $this->assertSame('Grade 11', $student->grade_level);
        $this->assertSame('term1', $student->term);

        // The combined "Track - Strand" field lands as two columns — and the
        // strand is stored as its acronym. The register speaks longhand; the
        // record, the section name and the class list all read STEM.
        $this->assertSame('ACADEMIC TRACK', $student->track);
        $this->assertSame('STEM', $student->strand);
    }

    public function test_an_invalid_row_is_left_out_of_the_commit(): void
    {
        $this->section();

        [$batch] = $this->commit([
            ['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan'],
            ['lrn' => '1234', 'name' => 'Short, Lrn'],
        ]);

        $this->assertSame(1, Student::count());
        $this->assertSame(1, $batch->rows_imported);
        $this->assertSame(1, $batch->rows_invalid);
    }

    public function test_a_batch_cannot_be_committed_twice(): void
    {
        $this->section();
        [$batch] = $this->commit([['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan']]);

        $this->actingAs($this->registrar())
            ->postJson('/registrar/import/'.$batch->id.'/commit')
            ->assertStatus(422);

        $this->assertSame(1, Student::count());
    }

    /* ------------------------------------------------------------------
     | Duplicate handling
     |------------------------------------------------------------------ */

    private function existingLearner(array $attributes = []): Student
    {
        return Student::create(array_merge([
            'student_no' => '2026-09999', 'lrn' => '136271090845',
            'first_name' => 'Juan', 'last_name' => 'Dela Cruz', 'gender' => 'Male',
            'academic_year' => '2026-2027', 'grade_level' => 'Grade 8',
            'enrollment_status' => Student::OFFICIALLY_ENROLLED, 'student_status' => Student::ACTIVE,
            'guardian_mobile' => '09171234567',
        ], $attributes));
    }

    public function test_a_duplicate_lrn_is_skipped_by_default_and_never_creates_a_second_learner(): void
    {
        $this->section();
        $this->existingLearner();

        [$batch] = $this->commit([
            ['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan', 'mobile' => '09185551234'],
        ]);

        $this->assertSame(1, Student::count());
        $this->assertSame(1, $batch->rows_skipped);
        $this->assertSame(0, $batch->rows_imported);
        $this->assertSame('09171234567', Student::first()->guardian_mobile);
    }

    public function test_a_duplicate_is_reported_as_a_decision_rather_than_an_error(): void
    {
        $this->section();
        $this->existingLearner();

        $result = $this->upload($this->k10File([
            ['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan'],
        ]));

        $row = $result['rows'][0];

        // Not "invalid" — re-importing a corrected sheet is the ordinary case,
        // and filing it as a fault would send the Registrar to fix a row that is
        // perfectly correct.
        $this->assertSame(LearnerImportValidator::DUPLICATE, $row['status']);
        $this->assertSame([], $row['errors']);
        $this->assertSame('2026-09999', $row['existing']['student_no']);
        $this->assertSame('09171234567', $row['existing']['fields']['guardian_mobile']);
    }

    public function test_updating_an_existing_record_requires_explicit_confirmation(): void
    {
        $this->section();
        $this->existingLearner();

        $this->upload(
            $this->k10File([['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan', 'mobile' => '09185551234']]),
            ['duplicate_policy' => LearnerImport::UPDATE],
        );

        $batch = LearnerImport::latest('id')->first();

        $this->actingAs($this->registrar())
            ->postJson('/registrar/import/'.$batch->id.'/commit')
            ->assertStatus(422)
            ->assertJsonValidationErrors('confirm_updates');

        $this->assertSame('09171234567', Student::first()->guardian_mobile);
    }

    public function test_a_confirmed_update_changes_the_record_and_is_audited(): void
    {
        $this->section();
        $this->existingLearner();

        [$batch] = $this->commit(
            [['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan', 'mobile' => '09185551234']],
            ['duplicate_policy' => LearnerImport::UPDATE],
            ['confirm_updates' => true],
        );

        $this->assertSame(1, Student::count());
        $this->assertSame(1, $batch->rows_updated);
        $this->assertSame('09185551234', Student::first()->guardian_mobile);

        // The institutional number is the school's own key and is never reissued.
        $this->assertSame('2026-09999', Student::first()->student_no);

        $this->assertTrue(
            AuditLog::where('action', 'like', '%Learner updated by batch import%')->exists()
        );
    }

    public function test_a_blank_cell_in_an_update_never_clears_what_is_on_file(): void
    {
        $this->section();
        $this->existingLearner(['religion' => 'Roman Catholic']);

        $this->commit(
            [['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan', 'religion' => '']],
            ['duplicate_policy' => LearnerImport::UPDATE],
            ['confirm_updates' => true],
        );

        // A blank cell means "not supplied", never "erase this".
        $this->assertSame('Roman Catholic', Student::first()->religion);
    }

    /* ------------------------------------------------------------------
     | Legacy migration
     |------------------------------------------------------------------ */

    public function test_legacy_migration_raises_no_document_checklist(): void
    {
        $this->section();

        $this->commit(
            [['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan']],
            ['mode' => LearnerImport::LEGACY],
        );

        // These learners submitted their paperwork years before this system
        // existed; raising a fresh checklist would hand the Registrar hundreds
        // of requirements that were satisfied long ago.
        $this->assertSame(0, AdmissionDocument::count());
    }

    public function test_legacy_migration_never_rewrites_a_current_enrollment(): void
    {
        $this->section();
        $this->existingLearner(['grade_level' => 'Grade 10', 'academic_year' => '2026-2027']);

        $this->commit(
            [['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan', 'religion' => 'Islam']],
            ['mode' => LearnerImport::LEGACY, 'duplicate_policy' => LearnerImport::UPDATE, 'grade_level' => 'Grade 8'],
            ['confirm_updates' => true],
        );

        $student = Student::first();

        // A historical sheet describes a year already finished. It may correct a
        // personal detail; it must not move a Grade 10 learner back to Grade 8.
        $this->assertSame('Grade 10', $student->grade_level);
        $this->assertSame('Islam', $student->religion);
    }

    public function test_legacy_migration_never_duplicates_a_learner_across_school_years(): void
    {
        $this->section();
        $this->existingLearner(['academic_year' => '2024-2025']);

        $this->commit(
            [['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan']],
            ['mode' => LearnerImport::LEGACY, 'duplicate_policy' => LearnerImport::UPDATE],
            ['confirm_updates' => true],
        );

        $this->assertSame(1, Student::count());
    }

    /* ------------------------------------------------------------------
     | Cross-module connection — and its limits
     |------------------------------------------------------------------ */

    public function test_a_new_intake_gets_a_document_checklist_with_everything_pending(): void
    {
        $this->section();
        $this->commit([['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan']]);

        $documents = Student::first()->directDocuments;

        $this->assertSame(
            ['photo', 'psa', 'sf9'],
            $documents->pluck('doc_key')->sort()->values()->all(),
        );

        // Created, never satisfied. An import records what is required; the
        // Document workflow records what actually arrives.
        foreach ($documents as $document) {
            $this->assertSame(AdmissionDocument::PENDING, $document->status);
            $this->assertNull($document->path);
        }
    }

    public function test_a_pending_checklist_item_is_not_the_same_as_a_deferred_document(): void
    {
        $this->section();
        $this->commit([['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan']]);

        $student = Student::first();

        // The learner's checklist exists...
        $this->assertGreaterThan(0, $student->checklistDocuments()->count());

        // ...but nothing on it is a *deferral*. `outstandingDocuments()` means
        // "the Registrar agreed this could follow later" — the "To Follow"
        // concept an admission-sourced applicant can invoke and an import
        // never raises at all. A pending checklist item is a different fact:
        // paperwork nobody has handed in yet, which is exactly what still
        // gates the conversion below, just through its own gate rather than
        // this one.
        $this->assertSame(0, $student->outstandingDocuments()->count());

        // Registered but unverified: still held at Temporarily Enrolled.
        $this->assertFalse($student->fresh()->canBeMadeOfficial());

        foreach ($student->directDocuments as $document) {
            $document->forceFill([
                'status' => AdmissionDocument::VERIFIED_ORIGINAL,
                'verified_at' => now(),
            ])->save();
        }

        // Every requirement sighted: the Registrar's explicit "Confirm
        // Official Enrollment" act is now available.
        $this->assertTrue($student->fresh()->canBeMadeOfficial());
    }

    public function test_the_import_creates_no_assessment_payment_or_charge(): void
    {
        $this->section();
        $this->commit([['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan']]);

        // A figure invented here would be a fee nobody quoted. Accounting
        // assesses; the import only tells it there is a learner to assess.
        $this->assertSame(0, AccountingCharge::count());
        $this->assertSame(0, AdmissionAssessment::count());
        $this->assertSame(0, AdmissionPayment::count());
    }

    public function test_the_import_creates_the_academic_record_context_but_no_result(): void
    {
        $this->section();
        $this->commit([['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan']]);

        $record = StudentAcademicRecord::first();

        $this->assertNotNull($record);
        $this->assertSame('2026-2027', $record->school_year);
        $this->assertSame('Grade 8', $record->grade_level);

        // The context a result is later written into — not a result.
        $this->assertNull($record->average);
        $this->assertNull($record->eosy_result);
        $this->assertNull(Student::first()->eosy_status);
        $this->assertSame(0, StudentReportCard::count());
    }

    public function test_the_import_clears_nobody(): void
    {
        $this->section();
        $this->commit([['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan']]);

        $student = Student::first()->load('clearances');

        $this->assertSame(0, StudentClearance::count());

        // Every office reads Pending because a missing row *is* Pending — the
        // rule the whole clearance module rests on.
        foreach (SchoolHeadClearance::officeStates($student) as $office) {
            $this->assertFalse($office['cleared']);
            $this->assertSame('Pending', $office['status_label']);
        }

        $this->assertFalse($student->clearanceComplete());
    }

    public function test_an_imported_learner_lands_on_the_advisers_roster_through_their_section(): void
    {
        $adviser = User::create([
            'name' => 'Elena Reyes', 'email' => 'adviser@mmsc.edu.ph',
            'password' => 'password', 'role' => 'adviser', 'status' => 'Active',
        ]);

        $section = $this->section(['adviser_id' => $adviser->id]);

        $this->commit([['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan']]);

        $roster = AdviserPortalPresenter::payload($adviser, '2026-2027')['roster'];

        // Nothing for the adviser to add by hand — the section is the mechanism.
        $this->assertCount(1, $roster);
        $this->assertSame($section->id, $roster[0]['section_id']);
    }

    public function test_an_imported_learner_appears_on_the_registrars_clearance_matrix(): void
    {
        $this->section();
        $this->commit([['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan']]);

        $rows = RegistrarClearancePresenter::payload('2026-2027')['rows'];

        $this->assertCount(1, $rows);
        $this->assertSame('0 / 7 Complete', $rows[0]['progress_label']);
        $this->assertSame('PENDING', $rows[0]['state']);
    }

    /* ------------------------------------------------------------------
     | Audit and error export
     |------------------------------------------------------------------ */

    public function test_the_batch_records_everything_the_audit_needs(): void
    {
        $this->section();

        [$batch] = $this->commit([
            ['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan'],
            ['lrn' => '1234', 'name' => 'Short, Lrn'],
        ]);

        $this->assertStringStartsWith('IMP-', $batch->reference);
        $this->assertSame($this->registrar()->id, $batch->user_id);
        $this->assertSame(LearnerImport::NEW_INTAKE, $batch->mode);
        $this->assertSame('SF1-Grade8-Rizal.xls', $batch->file_name);
        $this->assertSame('2026-2027', $batch->academic_year);
        $this->assertSame('Grade 8', $batch->grade_level);
        $this->assertSame(2, $batch->rows_uploaded);
        $this->assertSame(1, $batch->rows_imported);
        $this->assertSame(1, $batch->rows_invalid);
        $this->assertNotNull($batch->committed_at);

        $entry = AuditLog::where('action', 'like', '%Learner batch committed%')->first();

        $this->assertNotNull($entry);
        $this->assertSame('warning', $entry->severity);
        $this->assertStringContainsString($batch->reference, $entry->action);
    }

    public function test_the_error_report_names_the_field_and_what_to_do_about_it(): void
    {
        $this->section();
        $this->upload($this->k10File([
            ['lrn' => '1234', 'name' => 'Short, Lrn'],
        ]));

        $batch = LearnerImport::latest('id')->first();

        $response = $this->actingAs($this->registrar())->get('/registrar/import/'.$batch->id.'/errors');

        $response->assertOk();

        $csv = $response->getContent();

        $this->assertStringContainsString('Suggested Correction', $csv);
        $this->assertStringContainsString('Short, Lrn', $csv);
        $this->assertStringContainsString('exactly 12 digits', $csv);
    }

    public function test_the_error_report_explains_a_duplicate_too(): void
    {
        $this->section();
        $this->existingLearner();
        $this->upload($this->k10File([['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan']]));

        $batch = LearnerImport::latest('id')->first();
        $csv = $this->actingAs($this->registrar())->get('/registrar/import/'.$batch->id.'/errors')->getContent();

        $this->assertStringContainsString('2026-09999', $csv);
        $this->assertStringContainsString('Update existing record', $csv);
    }

    /* ------------------------------------------------------------------
     | Re-validation at commit
     |------------------------------------------------------------------ */

    public function test_a_duplicate_created_after_the_preview_is_still_caught_at_commit(): void
    {
        $this->section();
        $this->upload($this->k10File([['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan']]));

        $batch = LearnerImport::latest('id')->first();

        // Somebody else enrols the same learner while the preview is on screen.
        $this->existingLearner();

        $this->actingAs($this->registrar())
            ->postJson('/registrar/import/'.$batch->id.'/commit')
            ->assertOk();

        // The commit re-validated rather than trusting the preview's verdict.
        $this->assertSame(1, Student::count());
        $this->assertSame(1, $batch->fresh()->rows_skipped);
        $this->assertSame(0, $batch->fresh()->rows_imported);
    }

    public function test_switching_the_duplicate_policy_revalidates_on_the_server(): void
    {
        $this->section();
        $this->existingLearner();
        $this->upload($this->k10File([['lrn' => '136271090845', 'name' => 'Dela Cruz, Juan']]));

        $batch = LearnerImport::latest('id')->first();

        $this->assertFalse(
            $this->actingAs($this->registrar())
                ->postJson('/registrar/import/'.$batch->id.'/revalidate', ['duplicate_policy' => LearnerImport::SKIP])
                ->json('result.can_commit')
        );

        $this->assertTrue(
            $this->actingAs($this->registrar())
                ->postJson('/registrar/import/'.$batch->id.'/revalidate', ['duplicate_policy' => LearnerImport::UPDATE])
                ->json('result.can_commit')
        );
    }
}
