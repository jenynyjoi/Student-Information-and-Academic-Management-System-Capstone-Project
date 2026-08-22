<?php

namespace App\Models;

use App\Support\SchoolCalendar;
use Illuminate\Database\Eloquent\Model;

/**
 * Which documents the school asks of a learner, by grade level and applicant
 * type — the one requirement list Admission, Batch Import, Student Records and
 * Document Requests all read.
 *
 * **This is a configuration of requirements, not an enrollment-status engine.**
 * It says what is asked for. What happens when one is missing stays with the
 * module that owns the consequence: Admission gates its own submission, Import
 * raises a Pending checklist, and the Registrar decides whether a learner is
 * Temporarily or Officially Enrolled. Settings deciding those outcomes is
 * exactly the "control everything" shape this module is kept narrow to avoid.
 *
 * **An empty table changes nothing.** The derived checklist in
 * {@see AdmissionApplication::documentChecklist()} is still the default; a row
 * here adds a document the school also wants, or marks a derived one optional.
 * A school that never opens this screen sees the behaviour it always had.
 *
 * **SF10 is not offered here, deliberately.** It is a permanent record that
 * moves school-to-school on an official request between registrars — it is
 * never collected from a family, so a checklist row for it would describe a
 * submission that cannot happen. MMSC's SF10 position is tracked by
 * `students.sf10_status` and the outbound record-transfer workflow instead, and
 * {@see scopedKeys()} refuses the key outright rather than letting one be
 * configured that no screen could ever satisfy.
 */
class DocumentRequirement extends Model
{
    /** Documents the school may configure — the ones the system can actually track. */
    public const CONFIGURABLE = ['psa', 'photo', 'sf9', 'moral', 'completion', 'esc', 'voucher'];

    /**
     * Never a checklist row, whatever a request asks for. See the class note:
     * a learner cannot hand in their own SF10.
     */
    public const NEVER_CONFIGURABLE = ['sf10'];

    /** @var array<string, string> */
    public const APPLICANT_TYPES = [
        'new' => 'New students',
        'transferee' => 'Transferees',
        'continuing' => 'Continuing learners',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_required' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => SchoolCalendar::forget());
        static::deleted(fn () => SchoolCalendar::forget());
    }

    /** @return array<string, string> */
    public static function catalog(): array
    {
        $defs = AdmissionApplication::DOCUMENT_DEFS;

        return collect(self::CONFIGURABLE)
            ->mapWithKeys(fn (string $key) => [$key => $defs[$key]['name'] ?? $key])
            ->all();
    }

    public function documentName(): string
    {
        return self::catalog()[$this->doc_key] ?? $this->doc_key;
    }

    /** `All grades · All applicants`, or whatever narrower scope was set. */
    public function scopeLabel(): string
    {
        $grade = $this->grade_level ?: 'All grades';
        $type = $this->applicant_type
            ? (self::APPLICANT_TYPES[$this->applicant_type] ?? $this->applicant_type)
            : 'All applicants';

        return $grade.' · '.$type;
    }

    /**
     * The school's configured requirements for one learner's situation, keyed
     * by document, with the most specific scope winning.
     *
     * Four scopes can match at once — every grade and every type, this grade
     * and every type, every grade and this type, and both. The narrowest is the
     * one the school meant: a rule written against "Grade 11, transferee" is a
     * deliberate exception to whatever the broad rule said, and reading them in
     * any other order would make the exception unwritable.
     *
     * @param  iterable<int, self>|null  $rows  pre-loaded rows, to avoid a query per learner
     * @return array<string, bool> doc_key => required
     */
    public static function forContext(?string $gradeLevel, ?string $applicantType, ?iterable $rows = null): array
    {
        $rows ??= SchoolCalendar::documentRequirements();

        $specificity = static function (self $row): int {
            return ($row->grade_level !== null ? 2 : 0) + ($row->applicant_type !== null ? 1 : 0);
        };

        $resolved = [];
        $winningScope = [];

        foreach ($rows as $row) {
            if ($row->grade_level !== null && $row->grade_level !== $gradeLevel) {
                continue;
            }

            if ($row->applicant_type !== null && $row->applicant_type !== $applicantType) {
                continue;
            }

            $rank = $specificity($row);

            if (($winningScope[$row->doc_key] ?? -1) > $rank) {
                continue;
            }

            $winningScope[$row->doc_key] = $rank;
            $resolved[$row->doc_key] = (bool) $row->is_required;
        }

        return $resolved;
    }

    /**
     * Filter a set of requested keys down to the ones that may be configured.
     *
     * @param  array<int, string>  $keys
     * @return array<int, string>
     */
    public static function scopedKeys(array $keys): array
    {
        return array_values(array_intersect($keys, self::CONFIGURABLE));
    }
}
