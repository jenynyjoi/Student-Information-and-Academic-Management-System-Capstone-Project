<?php

namespace App\Support;

use App\Models\AdmissionApplication;
use App\Models\DocumentRequest;
use App\Models\SchoolRecordRequest;
use App\Models\Section;
use App\Models\Student;
use Illuminate\Support\Collection;

/**
 * The Registrar header's search — one box across every record the portal holds.
 *
 * **It finds things; it never changes them.** Each hit carries where it lives
 * (`tab`) and what to open (`action` / `id`), and the portal navigates there.
 * The search result is a pointer, not a copy: the Registrar lands on the real
 * screen, which is the one that knows how to render and act on that record.
 *
 * **Five queries, capped, and only on a real search.** The database is remote
 * at roughly 270ms a round trip, so this deliberately runs one query per record
 * type rather than a clever union, refuses a query shorter than
 * {@see MIN_LENGTH}, and takes {@see PER_GROUP} from each. A search box that
 * fires per keystroke against a remote database would be the slowest thing in
 * the portal; the client debounces, and this keeps the ceiling low regardless.
 *
 * **Matching is case-insensitive on both sides.** SQLite's `LIKE` folds case
 * for ASCII and Postgres's does not, and the app runs on one in tests and the
 * other in production — comparing `lower(column)` against a lowered term is the
 * only way the same search finds the same learner in both.
 */
final class GlobalSearch
{
    public const MIN_LENGTH = 2;

    public const PER_GROUP = 6;

    /**
     * @return array<string, mixed>
     */
    public static function run(string $term, string $academicYear): array
    {
        $term = trim($term);

        if (mb_strlen($term) < self::MIN_LENGTH) {
            return [
                'query' => $term,
                'too_short' => true,
                'total' => 0,
                'groups' => [],
                'hint' => 'Type at least '.self::MIN_LENGTH.' characters.',
            ];
        }

        $groups = array_values(array_filter([
            self::learners($term, $academicYear),
            self::applications($term),
            self::sections($term, $academicYear),
            self::documentRequests($term),
            self::recordTransfers($term),
        ], fn (?array $group) => $group !== null));

        return [
            'query' => $term,
            'too_short' => false,
            'total' => array_sum(array_column($groups, 'count')),
            'groups' => $groups,
            'hint' => null,
        ];
    }

    /* ------------------------------------------------------------------ */

    /** @return array<string, mixed>|null */
    private static function learners(string $term, string $academicYear): ?array
    {
        $like = self::like($term);

        $rows = Student::query()
            ->with('section')
            ->where('academic_year', $academicYear)
            ->where(function ($q) use ($like) {
                self::whereAnyLower($q, ['first_name', 'last_name', 'middle_name', 'student_no', 'lrn'], $like);
            })
            ->orderBy('last_name')
            ->limit(self::PER_GROUP + 1)
            ->get();

        return self::group('Learners', 'records', 'solar:folder-with-files-bold', $rows, fn (Student $s) => [
            'id' => $s->id,
            'title' => $s->fullName(),
            'subtitle' => trim($s->student_no.($s->lrn ? ' · LRN '.$s->lrn : '')),
            // Section displayName() already includes the grade level.
            'meta' => $s->section ? $s->section->displayName() : $s->grade_level,
            'action' => 'openRecord',
        ]);
    }

    /** @return array<string, mixed>|null */
    private static function applications(string $term): ?array
    {
        $like = self::like($term);

        $rows = AdmissionApplication::query()
            ->whereNotNull('submitted_at')
            ->where(fn ($q) => $q->whereNull('source')->orWhere('source', '!=', 'balik_aral'))
            ->where(function ($q) use ($like) {
                self::whereAnyLower($q, [
                    'first_name', 'last_name', 'middle_name', 'reference_code',
                    'lrn', 'guardian_email', 'guardian_name',
                ], $like);
            })
            ->orderByDesc('submitted_at')
            ->limit(self::PER_GROUP + 1)
            ->get();

        return self::group('Applicants', 'review', 'solar:document-add-bold', $rows, fn (AdmissionApplication $a) => [
            'id' => $a->id,
            'title' => StudentText::uppercase($a->full_name ?: ($a->google_name ?: 'Unnamed applicant')),
            'subtitle' => $a->reference_code ?: 'No reference code yet',
            'meta' => $a->reviewStatusLabel(),
            'action' => 'openApplicant',
        ]);
    }

    /** @return array<string, mixed>|null */
    private static function sections(string $term, string $academicYear): ?array
    {
        $like = self::like($term);

        $rows = Section::query()
            ->withCount('students')
            ->where('academic_year', $academicYear)
            ->where(function ($q) use ($like) {
                self::whereAnyLower($q, ['name', 'grade_level', 'strand'], $like);
            })
            ->orderBy('grade_level')
            ->orderBy('name')
            ->limit(self::PER_GROUP + 1)
            ->get();

        return self::group('Sections', 'sectioning', 'solar:widget-4-bold', $rows, fn (Section $s) => [
            'id' => $s->id,
            'title' => $s->displayName(),
            'subtitle' => $s->students_count.' / '.$s->capacity.' learners',
            'meta' => $s->is_finalized ? 'Finalized' : 'Draft',
            'action' => 'openRoster',
        ]);
    }

    /** @return array<string, mixed>|null */
    private static function documentRequests(string $term): ?array
    {
        $like = self::like($term);

        $rows = DocumentRequest::query()
            ->with('student')
            ->where(function ($q) use ($like) {
                self::whereAnyLower($q, ['reference', 'document_label'], $like);
            })
            ->orderByDesc('created_at')
            ->limit(self::PER_GROUP + 1)
            ->get();

        return self::group('Document requests', 'requests', 'solar:printer-bold', $rows, fn (DocumentRequest $r) => [
            'id' => $r->id,
            'title' => $r->document_label,
            'subtitle' => $r->reference.' · '.($r->student?->fullName() ?? 'Unlinked learner'),
            'meta' => $r->statusLabel(),
            'action' => 'openDocRequest',
        ]);
    }

    /** @return array<string, mixed>|null */
    private static function recordTransfers(string $term): ?array
    {
        $like = self::like($term);

        $rows = SchoolRecordRequest::query()
            ->where(function ($q) use ($like) {
                self::whereAnyLower($q, ['reference', 'learner_name', 'school_name'], $like);
            })
            ->orderByDesc('created_at')
            ->limit(self::PER_GROUP + 1)
            ->get();

        return self::group('Record transfers', 'requests', 'solar:transfer-horizontal-bold', $rows, fn (SchoolRecordRequest $r) => [
            'id' => $r->id,
            'title' => $r->learner_name,
            // Named from MMSC's own position, exactly as the queue screen does —
            // outbound means we are the ones asking.
            'subtitle' => $r->reference.' · '.($r->direction === SchoolRecordRequest::OUTBOUND ? 'Outbound to ' : 'Inbound from ').$r->school_name,
            'meta' => $r->statusLabel(),
            'action' => 'openTransfer',
        ]);
    }

    /* ------------------------------------------------------------------ */

    /**
     * @param  Collection<int, mixed>  $rows
     * @return array<string, mixed>|null
     */
    private static function group(string $label, string $tab, string $icon, Collection $rows, callable $map): ?array
    {
        if ($rows->isEmpty()) {
            return null;
        }

        // One extra row is fetched purely to know whether there are more, so
        // the panel can say "showing 6 of more" instead of implying the list is
        // everything. It is dropped before the results go out.
        $more = $rows->count() > self::PER_GROUP;

        return [
            'label' => $label,
            'tab' => $tab,
            'icon' => $icon,
            'count' => min($rows->count(), self::PER_GROUP),
            'more' => $more,
            'rows' => $rows->take(self::PER_GROUP)->map($map)->values()->all(),
        ];
    }

    private static function like(string $term): string
    {
        // Escape the wildcards so a learner searching for "100%" does not match
        // the whole register.
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], mb_strtolower($term));

        return '%'.$escaped.'%';
    }

    /** @param  array<int, string>  $columns */
    private static function whereAnyLower($query, array $columns, string $like): void
    {
        foreach ($columns as $i => $column) {
            $method = $i === 0 ? 'whereRaw' : 'orWhereRaw';
            $query->{$method}('lower(coalesce('.$column.", '')) like ?", [$like]);
        }
    }
}
