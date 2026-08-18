<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LearnerImport;
use App\Support\LearnerImporter;
use App\Support\LearnerImportParser;
use App\Support\LearnerImportPresenter;
use App\Support\LearnerImportTemplate;
use App\Support\LearnerImportValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Learner Batch Import — the Registrar's SF1 / SF1-SHS intake.
 *
 * FOUR STEPS, AND NOTHING IS WRITTEN UNTIL THE FOURTH. Template → upload and
 * validate → preview → commit. The upload stores the file and reports what it
 * found; it creates no learner, and a Registrar who closes the modal at the
 * preview has changed nothing.
 *
 * **EVERY STEP RE-PARSES THE FILE.** Preview, error report and commit each read
 * the upload again and re-run the validator against the live database, rather
 * than trusting a snapshot taken at upload time. It costs a second parse and it
 * buys the thing that matters: an LRN that became a duplicate while the preview
 * sat on screen is caught at the moment of commit, not waved through on the
 * strength of a check that was true ten minutes ago. It is the same
 * re-derive-server-side discipline the clearance and sectioning screens follow.
 *
 * The uploaded file lives on the **private** disk. A learner register carries
 * every child's birth date, address and guardian's mobile number.
 */
class LearnerImportController extends Controller
{
    /* ------------------------------------------------------------------
     | Step 2 — templates
     |----------------------------------------------------------------- */

    /**
     * DepEd's own register, pre-filled with the school header.
     *
     * A generated lookalike would be a different document; the Registrar
     * encodes into the form the school already knows, and the parser reads it
     * back by coordinate rather than guessing at column names.
     */
    public function template(Request $request, string $template): Response
    {
        self::assertTemplate($template);

        $context = $request->only(['academic_year', 'grade_level', 'section', 'term', 'track', 'strand', 'track_strand', 'shs_course']);

        try {
            $bytes = LearnerImportTemplate::workbook($template, $context);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['template' => $e->getMessage()]);
        }

        return response($bytes, 200, [
            'Content-Type' => $template === LearnerImport::TEMPLATE_SHS
                ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                : 'application/vnd.ms-excel',
            'Content-Disposition' => 'attachment; filename="'.LearnerImportTemplate::filename($template, $context).'"',
        ]);
    }

    /** The flat alternative, for a school whose old software exports CSV. */
    public function templateCsv(string $template): Response
    {
        self::assertTemplate($template);

        return response(LearnerImportTemplate::csv($template), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.LearnerImportTemplate::csvFilename($template).'"',
        ]);
    }

    /* ------------------------------------------------------------------
     | Steps 4–6 — upload, parse, validate
     |----------------------------------------------------------------- */

    public function upload(Request $request): JsonResponse
    {
        $data = $request->validate([
            'file' => [
                'required', 'file',
                // `extensions`, not `mimes`: a CSV exported by a school's old
                // software is served as text/plain as often as it is as
                // text/csv, and refusing a perfectly good register over a MIME
                // guess helps nobody. The parser refuses anything it cannot
                // actually read as a spreadsheet regardless.
                'extensions:'.implode(',', (array) config('mmsc.import.accepted_extensions', [])),
                'max:'.(int) config('mmsc.import.max_upload_kb', 10240),
            ],
            'mode' => ['required', 'in:'.LearnerImport::NEW_INTAKE.','.LearnerImport::LEGACY],
            'duplicate_policy' => ['required', 'in:'.LearnerImport::SKIP.','.LearnerImport::UPDATE],

            'academic_year' => ['required', 'string', 'max:20'],
            'grade_level' => ['nullable', 'string', 'max:30'],
            'section' => ['nullable', 'string', 'max:60'],
            'term' => ['nullable', 'string', 'max:20'],
            'track' => ['nullable', 'string', 'max:60'],
            'strand' => ['nullable', 'string', 'max:60'],
            'track_strand' => ['nullable', 'string', 'max:160'],
            'shs_course' => ['nullable', 'string', 'max:80'],

            'enrollment_status' => [
                'nullable',
                'in:'.implode(',', array_keys((array) config('mmsc.import.enrollment_statuses', []))),
            ],
        ], [
            'file.extensions' => 'This system reads .xlsx, .xls and .csv files only.',
        ]);

        $file = $request->file('file');

        // Private disk. A register names every child in a section along with
        // their birth date, home address and guardian's mobile number.
        $path = $file->store('learner-imports/'.now()->format('Y-m'), 'local');

        try {
            $parsed = LearnerImportParser::parse(
                Storage::disk('local')->path($path),
                $file->getClientOriginalName(),
            );
        } catch (RuntimeException $e) {
            // Nothing was created, so nothing is left behind either.
            Storage::disk('local')->delete($path);

            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }

        if ($parsed['rows'] === []) {
            Storage::disk('local')->delete($path);

            throw ValidationException::withMessages([
                'file' => 'That file has no learner rows in it. Check that the register was filled in below the header.',
            ]);
        }

        $context = self::context($data, $parsed);
        $rows = LearnerImportValidator::check($parsed['rows'], $parsed['template'], $context);

        $batch = LearnerImport::create([
            'reference' => LearnerImport::generateReference(),
            'user_id' => $request->user()->id,
            'mode' => $data['mode'],
            'template' => $parsed['template'],
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,

            'academic_year' => $context['academic_year'],
            'grade_level' => $context['grade_level'],
            'section' => $context['section'],
            'term' => $context['term'],
            'track' => $context['track'],
            'strand' => $context['strand'],

            'duplicate_policy' => $data['duplicate_policy'],
            'enrollment_status' => $data['enrollment_status'] ?? null,

            'rows_uploaded' => count($rows),
            'rows_ready' => self::count($rows, LearnerImportValidator::VALID),
            'rows_duplicate' => self::count($rows, LearnerImportValidator::DUPLICATE),
            'rows_invalid' => self::count($rows, LearnerImportValidator::INVALID),

            // Explicitly zero rather than left to the column default, so the
            // payload the preview renders carries real counts on the very first
            // response instead of nulls the view has to guard against.
            'rows_imported' => 0,
            'rows_updated' => 0,
            'rows_skipped' => 0,

            'status' => LearnerImport::VALIDATED,
        ]);

        AuditLog::record(
            'Learner batch uploaded for validation — '.$batch->reference.' · '.$batch->file_name
                .' ('.count($rows).' rows)',
            $batch->modeLabel().' · '.$batch->templateLabel(),
            'records',
        );

        return response()->json([
            'ok' => true,
            'message' => count($rows).' rows read from '.$batch->file_name.'. Nothing has been imported yet.',
            'result' => LearnerImportPresenter::result($batch, $rows, $parsed['truncated']),
        ]);
    }

    /**
     * Re-validate a batch that is already on screen.
     *
     * Used by the duplicate-policy switch: choosing "Update existing record"
     * changes which rows are committable, and the answer must come from the
     * server rather than being recomputed in the browser.
     */
    public function revalidate(Request $request, LearnerImport $import): JsonResponse
    {
        self::assertOpen($import);

        $data = $request->validate([
            'duplicate_policy' => ['required', 'in:'.LearnerImport::SKIP.','.LearnerImport::UPDATE],
        ]);

        $import->forceFill(['duplicate_policy' => $data['duplicate_policy']])->save();

        [$rows, $truncated] = self::reparse($import);

        return response()->json([
            'ok' => true,
            'message' => $data['duplicate_policy'] === LearnerImport::UPDATE
                ? 'Duplicates will update the existing learner record. Review each change before committing.'
                : 'Duplicates will be skipped.',
            'result' => LearnerImportPresenter::result($import, $rows, $truncated),
        ]);
    }

    /* ------------------------------------------------------------------
     | Step 18 — error export
     |----------------------------------------------------------------- */

    /**
     * The rows that failed, with what to do about each.
     *
     * One line per error rather than per row, so a learner with two problems
     * does not send the Registrar back to the spreadsheet twice.
     */
    public function errors(LearnerImport $import): Response
    {
        [$rows] = self::reparse($import);

        $handle = fopen('php://temp', 'r+');

        foreach (LearnerImportPresenter::errorReport($rows) as $line) {
            fputcsv($handle, $line);
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return response("\xEF\xBB\xBF".$csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$import->reference.'-errors.csv"',
        ]);
    }

    /* ------------------------------------------------------------------
     | Step 9 — commit
     |----------------------------------------------------------------- */

    public function commit(Request $request, LearnerImport $import): JsonResponse
    {
        self::assertOpen($import);

        // Updating an existing learner from a spreadsheet is an authorised act,
        // not a convenience — so it is confirmed explicitly rather than carried
        // over from whatever the upload form happened to have selected.
        if ($import->duplicate_policy === LearnerImport::UPDATE) {
            $request->validate([
                'confirm_updates' => ['accepted'],
            ], [
                'confirm_updates.accepted' => 'Confirm that existing learner records may be updated from this file.',
            ]);
        }

        [$rows] = self::reparse($import);

        $result = LearnerImporter::commit($import, $rows, $request->user());

        $import->forceFill([
            'status' => LearnerImport::COMMITTED,
            'committed_at' => now(),
            'rows_imported' => $result['imported'],
            'rows_updated' => $result['updated'],
            'rows_skipped' => $result['skipped'],
            'rows_invalid' => $result['invalid'],
        ])->save();

        AuditLog::record(
            'Learner batch committed — '.$import->reference.' · '.$import->file_name
                .': '.$result['imported'].' imported, '.$result['updated'].' updated, '
                .$result['skipped'].' skipped, '.$result['invalid'].' invalid',
            $import->modeLabel().' · '.$import->templateLabel().' · S.Y. '.$import->academic_year,
            'records',
            'warning',
        );

        return response()->json([
            'ok' => true,
            'message' => self::summary($result),
            'result' => LearnerImportPresenter::result($import, $rows),
            'options' => LearnerImportPresenter::options($import->academic_year),
        ]);
    }

    /**
     * Throw the batch away without importing anything.
     *
     * The record stays — that a Registrar uploaded a file and abandoned it is
     * itself worth being able to see — but the file does not, because it is a
     * roomful of children's personal details with no reason to remain on disk.
     */
    public function discard(LearnerImport $import): JsonResponse
    {
        self::assertOpen($import);

        Storage::disk('local')->delete($import->file_path);

        $import->forceFill(['status' => LearnerImport::DISCARDED])->save();

        return response()->json([
            'ok' => true,
            'message' => $import->reference.' discarded. Nothing was imported.',
        ]);
    }

    /* ------------------------------------------------------------------ */

    /**
     * Re-read and re-validate the batch's file.
     *
     * @return array{0: array<int, array<string, mixed>>, 1: bool}
     */
    private static function reparse(LearnerImport $import): array
    {
        if (! Storage::disk('local')->exists($import->file_path)) {
            throw ValidationException::withMessages([
                'file' => 'The uploaded file for '.$import->reference.' is no longer on the server. Upload it again.',
            ]);
        }

        try {
            $parsed = LearnerImportParser::parse(
                Storage::disk('local')->path($import->file_path),
                $import->file_name,
            );
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }

        $context = [
            'academic_year' => $import->academic_year,
            'grade_level' => $import->grade_level,
            'section' => $import->section,
            'term' => $import->term,
            'track' => $import->track,
            'strand' => $import->strand,
        ];

        return [
            LearnerImportValidator::check($parsed['rows'], $import->template, $context),
            $parsed['truncated'],
        ];
    }

    /**
     * What the batch is being imported into.
     *
     * The Registrar's choices win over the sheet's own header. They are the one
     * who knows which year and section they meant, and a register downloaded
     * last term will still carry last term's header.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $parsed
     * @return array<string, mixed>
     */
    private static function context(array $data, array $parsed): array
    {
        $header = $parsed['header'] ?? [];

        $fallback = fn (string $key, ?string $headerKey = null) => filled($data[$key] ?? null)
            ? trim((string) $data[$key])
            : (filled($header[$headerKey ?? $key] ?? null) ? trim((string) $header[$headerKey ?? $key]) : null);

        $term = $fallback('term');

        // Track and strand may arrive combined ("ACADEMIC TRACK - STEM") or as
        // two fields; both shapes resolve to the same pair.
        [$track, $strand] = LearnerImportValidator::trackAndStrand([], [
            'track' => $fallback('track'),
            'strand' => $fallback('strand'),
            'track_strand' => $fallback('track_strand'),
        ]);

        return [
            'academic_year' => $data['academic_year'],
            'grade_level' => LearnerImportValidator::gradeLevel((string) ($fallback('grade_level') ?? '')),
            'section' => $fallback('section'),
            'term' => $term === null ? null : LearnerImportValidator::term($term),
            'track' => $track,
            'strand' => $strand,
            'shs_course' => $fallback('shs_course', 'course'),
        ];
    }

    private static function assertTemplate(string $template): void
    {
        abort_unless(
            in_array($template, [LearnerImport::TEMPLATE_K10, LearnerImport::TEMPLATE_SHS], true),
            404,
        );
    }

    private static function assertOpen(LearnerImport $import): void
    {
        if ($import->status === LearnerImport::VALIDATED) {
            return;
        }

        throw ValidationException::withMessages([
            'import' => $import->isCommitted()
                ? $import->reference.' has already been committed. Upload a new file to import more learners.'
                : $import->reference.' was discarded. Upload the file again to import it.',
        ]);
    }

    /** @param  array<int, array<string, mixed>>  $rows */
    private static function count(array $rows, string $status): int
    {
        return collect($rows)->where('status', $status)->count();
    }

    /** @param  array<string, mixed>  $result */
    private static function summary(array $result): string
    {
        $parts = [$result['imported'].' learner'.($result['imported'] === 1 ? '' : 's').' imported'];

        if ($result['updated'] > 0) {
            $parts[] = $result['updated'].' updated';
        }

        if ($result['skipped'] > 0) {
            $parts[] = $result['skipped'].' duplicate'.($result['skipped'] === 1 ? '' : 's').' skipped';
        }

        if ($result['invalid'] > 0) {
            $parts[] = $result['invalid'].' invalid row'.($result['invalid'] === 1 ? '' : 's').' left out';
        }

        return implode(' · ', $parts).'.';
    }
}
