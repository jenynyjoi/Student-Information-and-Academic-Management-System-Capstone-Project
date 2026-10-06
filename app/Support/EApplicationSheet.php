<?php

namespace App\Support;

use App\Models\AdmissionApplication;
use Illuminate\Support\Str;

/**
 * Flattens an application into exactly the boxes on MMSC's official paper
 * Application Form.
 *
 * Lives here rather than in a controller because two very different callers
 * need the identical sheet: the applicant printing their own copy from
 * `/apply-now`, and the Registrar opening it from the Admission Review queue.
 * Any drift between those two would mean the form the applicant brings to the
 * counter no longer matches the one on the Registrar's screen.
 */
final class EApplicationSheet
{
    /**
     * Anything the online form never collects (mode of payment, ESC ID, the
     * signature) stays blank for MMSC to complete by hand.
     *
     * @return array<string, mixed>
     */
    public static function fields(AdmissionApplication $application): array
    {
        $isTransferee = $application->applicant_type === 'transferee';

        return array_map(
            fn ($value) => is_string($value)
                ? StudentText::uppercase($value)
                : (is_array($value)
                    ? array_map(fn ($item) => is_string($item) ? StudentText::uppercase($item) : $item, $value)
                    : $value),
            [
                'application_no' => $application->reference_code,
                'grade_level' => AdmissionApplication::GRADE_LEVELS[$application->grade_level] ?? null,
                'grade_level_detail' => self::strandLine($application),
                'lrn' => $application->lrn,
                'mode_of_payment' => null,
                'esc_id_no' => null,

                'last_name' => $application->last_name,
                'first_name' => $application->first_name,
                'middle_name' => $application->middle_name,
                'suffix' => $application->suffix,

                'address' => self::address($application),
                'telephone_no' => $application->telephone_no,

                'gender' => $application->gender,
                'birthday' => $application->date_of_birth?->format('F j, Y'),
                'birthplace' => $application->place_of_birth,
                'nationality' => $application->nationality,
                'religion' => $application->religion,

                'school_last_attended' => $isTransferee ? $application->prev_school_name : null,
                'last_grade_completed' => $isTransferee ? $application->last_grade_completed : null,
                'last_school_year_attended' => $isTransferee ? self::schoolYearCompleted($application) : null,
                'school_graduated' => $isTransferee ? null : $application->prev_school_name,
                'last_school_year_completed' => $isTransferee ? null : self::schoolYearCompleted($application),

                'father_name' => $application->father_name,
                'father_occupation' => $application->father_occupation,
                'mother_name' => $application->mother_name,
                'mother_occupation' => $application->mother_occupation,

                'guardian_name' => $application->guardian_name,
                'guardian_relation' => $application->guardian_relation,
                'guardian_mobile' => self::mobile($application->guardian_mobile),

                'siblings' => self::siblings($application),
                'school_year' => self::schoolYear($application),
            ]
        );
    }

    /**
     * Chromium loads the sheet from a temp file, so an asset() URL would point
     * outside its file:// context. Inlining the logo keeps it self-contained —
     * the same reason the password-reset email embeds its copy.
     */
    public static function logoDataUri(): string
    {
        $path = public_path('images/messiah-logo.png');

        if (! is_file($path)) {
            return '';
        }

        return 'data:image/png;base64,'.base64_encode((string) file_get_contents($path));
    }

    /**
     * Senior High is the only level where the grade alone doesn't identify the
     * program, so the strand is printed under it — e.g. "Academic Strand — STEM".
     * Only the strand's short code is used; its full title would wrap the box
     * several times over.
     */
    private static function strandLine(AdmissionApplication $application): ?string
    {
        if ($application->grade_level !== 'shs' || blank($application->shs_track)) {
            return null;
        }

        $track = AdmissionApplication::SHS_TRACKS[$application->shs_track] ?? null;

        $strand = collect(AdmissionApplication::SHS_STRANDS[$application->shs_track] ?? [])
            ->firstWhere('value', $application->shs_strand);

        $code = $strand ? Str::before($strand['label'], ' — ') : null;

        return collect([$track, $code])->filter()->implode(' — ');
    }

    private static function schoolYearCompleted(AdmissionApplication $application): ?string
    {
        return $application->school_year_completed === 'Other'
            ? $application->school_year_completed_other
            : $application->school_year_completed;
    }

    private static function address(AdmissionApplication $application): ?string
    {
        $parts = collect([
            $application->address_street,
            $application->address_barangay,
            $application->address_city,
            $application->address_province,
            $application->address_zip,
        ])->filter();

        return $parts->isEmpty() ? null : $parts->implode(', ');
    }

    /** Display 09171234567 as 0917 123 4567, matching the on-screen form. */
    private static function mobile(?string $digits): ?string
    {
        if (blank($digits) || strlen($digits) !== 11) {
            return $digits;
        }

        return substr($digits, 0, 4).' '.substr($digits, 4, 3).' '.substr($digits, 7);
    }

    /**
     * Four numbered sibling slots, padded with blanks so the ruled lines on the
     * form always print even when the applicant listed fewer.
     *
     * @return array<int, string>
     */
    private static function siblings(AdmissionApplication $application): array
    {
        $rows = collect($application->siblings ?? [])
            ->map(fn (array $sibling) => collect([$sibling['name'] ?? null, $sibling['grade'] ?? null])
                ->filter()
                ->implode(' — '))
            ->filter()
            ->take(4)
            ->values()
            ->all();

        return array_pad($rows, 4, '');
    }

    /**
     * The form prints "SCHOOL YEAR 20 __ - 20 __", so hand the view the two
     * pairs of digits that fill those blanks.
     *
     * @return array{0: string, 1: string}
     */
    private static function schoolYear(AdmissionApplication $application): array
    {
        $years = explode('-', (string) $application->academic_year);

        return [
            substr($years[0] ?? '', -2),
            substr($years[1] ?? '', -2),
        ];
    }
}
