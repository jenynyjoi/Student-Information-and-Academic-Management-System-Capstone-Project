<?php

namespace App\Support;

use App\Models\AdmissionApplication;
use App\Models\Student;

final class Lrn
{
    public static function normalize(mixed $value): ?string
    {
        $digits = preg_replace('/\D+/', '', trim((string) $value));

        return $digits === '' ? null : $digits;
    }

    public static function message(string $lrn): string
    {
        return "LRN {$lrn} is already registered in the system";
    }

    public static function taken(?string $lrn, ?int $studentId = null, ?int $applicationId = null): bool
    {
        $lrn = self::normalize($lrn);

        if ($lrn === null) {
            return false;
        }

        $registeredApplication = AdmissionApplication::query()
            ->where('status', AdmissionApplication::STATUS_SUBMITTED)
            ->where(function ($query) {
                $query->whereNull('review_status')
                    ->orWhereNotIn('review_status', [
                        AdmissionApplication::REVIEW_REJECTED,
                        AdmissionApplication::REVIEW_EXPIRED,
                    ]);
            })
            ->where('lrn', $lrn)
            ->when($applicationId !== null, fn ($query) => $query->where('id', '!=', $applicationId))
            ->exists();

        return Student::query()
            ->where('lrn', $lrn)
            ->when($studentId !== null, fn ($query) => $query->where('id', '!=', $studentId))
            ->exists()
            || $registeredApplication;
    }
}
