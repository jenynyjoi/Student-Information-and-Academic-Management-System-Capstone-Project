<?php

namespace App\Support;

/**
 * Senior High strands, resolved to one canonical form.
 *
 * **THE ACRONYM IS THE VALUE.** `students.strand` and `sections.strand` hold
 * `STEM`, `ABM`, `HUMSS`, `ICT` — never the longhand and never a slug. That is
 * what a school says out loud, what fits in a section name, and what a class
 * list has room for; "Grade 11 — SCIENCE TECHNOLOGY ENGINEERING AND MATHEMATICS
 * A" is not a section name anybody would write.
 *
 * The longhand exists for exactly one purpose: DepEd's SF1-SHS register is
 * filled in longhand, so {@see fullName()} is what the import reads and the
 * export writes. Between those two edges, the code.
 *
 * {@see normalise()} accepts every spelling that turns up in practice — the
 * code, the longhand, the lowercase slugs this system used before codes
 * existed, and a combined "ACADEMIC TRACK - STEM" — and returns the code or
 * null. Null is a real answer: an unrecognised strand is reported, never
 * invented.
 */
final class Strand
{
    /** @return array<int, array<string, mixed>> */
    public static function all(): array
    {
        return array_values((array) config('mmsc.sectioning.strands', []));
    }

    /** @return array<int, string> */
    public static function codes(): array
    {
        return array_column(self::all(), 'code');
    }

    /**
     * The canonical code for whatever arrived, or null if it is not a strand
     * this school offers.
     *
     * Matched loosely on purpose — a register typed by hand differs on case,
     * punctuation, ampersands and the word "and" — but never guessed: a value
     * that resolves to nothing comes back null so the caller can say so.
     */
    public static function normalise(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        // "ACADEMIC TRACK - STEM" and "TVL TRACK - ICT" both arrive from the
        // SF1-SHS header, where track and strand share one cell.
        [$left, $right] = LearnerImportValidator::splitTrackStrand($value);
        $candidates = array_filter([$value, $right, $left]);

        foreach ($candidates as $candidate) {
            $needle = self::key($candidate);

            if ($needle === '') {
                continue;
            }

            foreach (self::all() as $strand) {
                $haystack = array_merge(
                    [$strand['code'], $strand['full']],
                    (array) ($strand['aliases'] ?? []),
                );

                foreach ($haystack as $known) {
                    if ($needle === self::key($known)) {
                        return $strand['code'];
                    }
                }
            }
        }

        return null;
    }

    /** @return array<string, mixed>|null */
    public static function find(?string $value): ?array
    {
        $code = self::normalise($value);

        if ($code === null) {
            return null;
        }

        return collect(self::all())->firstWhere('code', $code);
    }

    /** The longhand DepEd's register asks for. Falls back to the code. */
    public static function fullName(?string $value): ?string
    {
        $strand = self::find($value);

        return $strand === null ? self::normalise($value) : $strand['full'];
    }

    public static function track(?string $value): ?string
    {
        return self::find($value)['track'] ?? null;
    }

    /** "ACADEMIC TRACK - SCIENCE TECHNOLOGY ENGINEERING AND MATHEMATICS". */
    public static function trackAndStrand(?string $value): ?string
    {
        $strand = self::find($value);

        return $strand === null
            ? null
            : $strand['track'].' - '.$strand['full'];
    }

    /**
     * What a dropdown offers: the code as the value, the longhand as the hint.
     *
     * @return array<int, array<string, string>>
     */
    public static function options(): array
    {
        return collect(self::all())
            ->map(fn (array $s) => [
                'code' => $s['code'],
                'full' => $s['full'],
                'track' => $s['track'],
                'label' => $s['code'].' — '.self::titleCase($s['full']),
            ])
            ->values()
            ->all();
    }

    /**
     * Whether two strand values mean the same thing.
     *
     * Used wherever a learner is matched to a section: rows written before
     * codes existed still hold lowercase slugs, and a section created today
     * holds `STEM`. Comparing the raw columns would refuse a placement that is
     * perfectly correct.
     */
    public static function matches(?string $a, ?string $b): bool
    {
        return self::normalise($a) === self::normalise($b);
    }

    private static function key(string $value): string
    {
        $value = str_replace('&', ' and ', mb_strtolower($value));

        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', $value));
    }

    /** "Science Technology Engineering And Mathematics" for a dropdown hint. */
    private static function titleCase(string $value): string
    {
        return mb_convert_case(mb_strtolower($value), MB_CASE_TITLE, 'UTF-8');
    }
}
