<?php

namespace App\Support;

use App\Models\LearnerImport;
use App\Models\Section;
use App\Models\Student;

/**
 * What the import wizard sees.
 *
 * Two payloads, deliberately apart. `options()` is the chrome the wizard always
 * needs — the modes, the templates, the sections a learner can actually be
 * placed into, the recent batches. `result()` is what one uploaded file
 * produced, and it exists only while a batch is on screen.
 */
final class LearnerImportPresenter
{
    /**
     * Seeded with the page. Small on purpose: the wizard is a modal that most
     * page loads never open.
     *
     * @return array<string, mixed>
     */
    public static function options(string $academicYear): array
    {
        $sections = Section::query()
            ->where('academic_year', $academicYear)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        return array_merge(self::blank($academicYear), [
            'grade_levels' => $sections->pluck('grade_level')->unique()->values()->all(),

            'sections' => $sections->map(fn (Section $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'grade_level' => $s->grade_level,
                'strand' => $s->strand,
                'label' => $s->displayName(),
                'finalized' => (bool) $s->is_finalized,
            ])->values()->all(),

            'recent' => LearnerImport::query()
                ->with('user')
                ->where('status', LearnerImport::COMMITTED)
                ->orderByDesc('committed_at')
                ->limit(8)
                ->get()
                ->map(fn (LearnerImport $b) => self::batch($b))
                ->values()->all(),
        ]);
    }

    /**
     * Everything the wizard's chrome needs that costs no query, plus empty
     * stand-ins for the three things that do.
     *
     * The Import Batch modal is one most Registrar page loads never open, so
     * the section list and the recent-batch log are fetched on first open; see
     * {@see SectioningPresenter::blank()} for the reasoning. The vocabularies
     * below are config, so they are the real ones either way.
     *
     * @return array<string, mixed>
     */
    public static function blank(string $academicYear): array
    {
        return [
            'academic_year' => $academicYear,
            'max_rows' => (int) config('mmsc.import.max_rows', 5000),
            'accepted' => (array) config('mmsc.import.accepted_extensions', []),

            'modes' => [
                [
                    'key' => LearnerImport::NEW_INTAKE,
                    'title' => 'New intake',
                    'sub' => 'New, incoming and transferring learners, or a feeder school\'s list.',
                    'note' => 'Creates the learner, their enrollment and a blank document checklist. '
                        .'You choose the enrollment status — nothing is assumed.',
                    'fg' => '#0d4c8f',
                ],
                [
                    'key' => LearnerImport::LEGACY,
                    'title' => 'Legacy migration',
                    'sub' => 'Existing MMSC learners and historical records from the previous system.',
                    'note' => 'Matches on LRN and never duplicates a learner. Raises no document checklist, '
                        .'no assessment and no clearance — those happened before this system existed.',
                    'fg' => '#15803d',
                ],
            ],

            'templates' => [
                [
                    'key' => LearnerImport::TEMPLATE_K10,
                    'label' => 'Elementary – JHS',
                    'sub' => 'DepEd SF1 School Register',
                    'available' => is_file(LearnerImportSchema::templatePath(LearnerImport::TEMPLATE_K10)),
                ],
                [
                    'key' => LearnerImport::TEMPLATE_SHS,
                    'label' => 'Grades 11 – 12',
                    'sub' => 'DepEd SF1-SHS School Register — prepared per term',
                    'available' => is_file(LearnerImportSchema::templatePath(LearnerImport::TEMPLATE_SHS)),
                ],
            ],

            'enrollment_statuses' => collect(config('mmsc.import.enrollment_statuses', []))
                ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
                ->values()->all(),

            'grade_levels' => [],
            'sections' => [],

            // Senior High runs three terms a school year, so an SF1-SHS batch
            // has to say which one it is.
            'terms' => collect(AcademicTerm::termsFor('Grade 11'))
                ->map(fn (string $term) => ['key' => $term, 'label' => AcademicTerm::label($term)])
                ->all(),

            'shs_grades' => array_values((array) config('mmsc.academic_terms.term_based_grades', [])),

            // Shown beside the Track and Strand field so the Registrar types the
            // one shape the register and the record both expect.
            'track_strand_example' => LearnerImportValidator::TRACK_STRAND_EXAMPLE,

            'recent' => [],
        ];
    }

    /** @return array<string, mixed> */
    public static function batch(LearnerImport $batch): array
    {
        return [
            'id' => $batch->id,
            'reference' => $batch->reference,
            'mode' => $batch->mode,
            'mode_label' => $batch->modeLabel(),
            'template' => $batch->template,
            'template_label' => $batch->templateLabel(),
            'file_name' => $batch->file_name,
            'academic_year' => $batch->academic_year,
            'grade_level' => $batch->grade_level,
            'section' => $batch->section,
            'term' => $batch->term ? AcademicTerm::label($batch->term) : null,
            'track_strand' => LearnerImportValidator::formatTrackStrand($batch->track, $batch->strand),
            'duplicate_policy' => $batch->duplicate_policy,
            'enrollment_status' => $batch->enrollment_status,
            'status' => $batch->status,
            'committed' => $batch->isCommitted(),
            'user' => $batch->user?->name,
            'committed_at' => $batch->committed_at?->format('M d, Y · g:i A'),
            'created_at' => $batch->created_at?->format('M d, Y · g:i A'),

            'counts' => [
                'uploaded' => $batch->rows_uploaded,
                'ready' => $batch->rows_ready,
                'duplicate' => $batch->rows_duplicate,
                'invalid' => $batch->rows_invalid,
                'imported' => $batch->rows_imported,
                'updated' => $batch->rows_updated,
                'skipped' => $batch->rows_skipped,
            ],
        ];
    }

    /**
     * One validated file, ready for the preview screen.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    public static function result(LearnerImport $batch, array $rows, bool $truncated = false): array
    {
        $ready = collect($rows)->where('status', LearnerImportValidator::VALID);
        $duplicates = collect($rows)->where('status', LearnerImportValidator::DUPLICATE);
        $invalid = collect($rows)->where('status', LearnerImportValidator::INVALID);

        return [
            'batch' => self::batch($batch),

            // The four counters the spec asks for, in its order.
            'summary' => [
                [
                    'key' => 'ready', 'label' => 'Ready to Import', 'value' => $ready->count(),
                    'sub' => 'valid rows', 'bg' => '#f0fdf4', 'border' => '#bbf7d0', 'fg' => '#15803d',
                ],
                [
                    'key' => 'duplicate', 'label' => 'Duplicate LRN', 'value' => $duplicates->count(),
                    'sub' => 'already in the registry', 'bg' => '#fff7ed', 'border' => '#fed7aa', 'fg' => '#c2410c',
                ],
                [
                    'key' => 'invalid', 'label' => 'Invalid — Needs Fix', 'value' => $invalid->count(),
                    'sub' => 'blocked until corrected', 'bg' => '#fef2f2', 'border' => '#fecaca', 'fg' => '#b91c1c',
                ],
                [
                    'key' => 'total', 'label' => 'Total Rows', 'value' => count($rows),
                    'sub' => 'in this batch', 'bg' => '#f8fafc', 'border' => '#e2e8f0', 'fg' => '#334155',
                ],
            ],

            'rows' => collect($rows)->map(fn (array $row) => self::row($row))->values()->all(),

            'has_duplicates' => $duplicates->isNotEmpty(),
            'has_invalid' => $invalid->isNotEmpty(),
            // Duplicate rows are rejected, never skipped into an update. Valid
            // rows may still be imported from the same file.
            'can_commit' => $ready->isNotEmpty(),

            'truncated' => $truncated,
            'truncated_message' => $truncated
                ? 'Only the first '.number_format((int) config('mmsc.import.max_rows', 5000))
                    .' rows were read. Split the file and import the rest as a second batch.'
                : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private static function row(array $row): array
    {
        $chrome = match ($row['status']) {
            LearnerImportValidator::VALID => [
                'label' => 'Valid', 'note' => 'Ready to import',
                'bg' => '#dcfce7', 'fg' => '#15803d', 'icon' => 'solar:check-circle-bold',
            ],
            LearnerImportValidator::DUPLICATE => [
                'label' => 'Duplicate LRN',                 'note' => 'Rejected — this LRN is already registered',
                'bg' => '#ffedd5', 'fg' => '#c2410c', 'icon' => 'solar:copy-bold',
            ],
            default => [
                'label' => 'Invalid', 'note' => collect($row['errors'])->pluck('message')->implode(' '),
                'bg' => '#fee2e2', 'fg' => '#b91c1c', 'icon' => 'solar:close-circle-bold',
            ],
        };

        return array_merge($row, [
            'status_label' => $chrome['label'],
            'status_note' => $chrome['note'],
            'status_bg' => $chrome['bg'],
            'status_fg' => $chrome['fg'],
            'status_icon' => $chrome['icon'],

            'level_label' => trim(($row['grade_level'] ?? '—').($row['section'] ? ' — '.$row['section'] : '')),
        ]);
    }

    /**
     * The error report, as rows for a CSV.
     *
     * One line per *error*, not per row: a learner with a bad LRN and a missing
     * birth date has two things to fix, and collapsing them into one line would
     * send the Registrar back to the sheet twice.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<int, string>>
     */
    public static function errorReport(array $rows): array
    {
        $lines = [['Row', 'Sheet Row', 'LRN', 'Learner Name', 'Field', 'Error', 'Suggested Correction']];

        foreach ($rows as $row) {
            if ($row['status'] === LearnerImportValidator::DUPLICATE) {
                $duplicateMessage = $row['existing'] !== null
                    ? 'Duplicate — this LRN already belongs to '
                        .($row['existing']['name'] ?? 'a learner on file')
                        .' ('.($row['existing']['student_no'] ?? '').').'
                    : 'Duplicate — this LRN appears more than once in the uploaded file.';
                $duplicateSuggestion = $row['existing'] !== null
                    ? 'Remove this row from the upload and use the existing learner record instead.'
                    : 'Keep one row for this LRN and correct or remove the other duplicate row.';

                $lines[] = [
                    (string) $row['number'],
                    (string) $row['sheet_row'],
                    (string) $row['lrn'],
                    (string) $row['name'],
                    'LRN',
                    $duplicateMessage,
                    $duplicateSuggestion,
                ];

                foreach ($row['errors'] as $error) {
                    if ($error['label'] === 'lrn') {
                        continue;
                    }

                    $lines[] = [
                        (string) $row['number'],
                        (string) $row['sheet_row'],
                        (string) $row['lrn'],
                        (string) $row['name'],
                        (string) $error['label'],
                        (string) $error['message'],
                        (string) $error['suggestion'],
                    ];
                }

                continue;
            }

            foreach ($row['errors'] as $error) {
                $lines[] = [
                    (string) $row['number'],
                    (string) $row['sheet_row'],
                    (string) $row['lrn'],
                    (string) $row['name'],
                    (string) $error['label'],
                    (string) $error['message'],
                    (string) $error['suggestion'],
                ];
            }
        }

        return $lines;
    }

    /** How many learners the registry already holds for a year — shown before an import. */
    public static function registrySize(string $academicYear): int
    {
        return Student::where('academic_year', $academicYear)->count();
    }
}
