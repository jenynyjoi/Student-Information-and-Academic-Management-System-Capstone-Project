<?php

namespace App\Support;

use App\Models\User;
use DateTimeInterface;
use Illuminate\Support\Carbon;

final class ReportTimezone
{
    public static function timezone(): string
    {
        return (string) config('mmsc.school.timezone', 'Asia/Manila');
    }

    public static function now(): Carbon
    {
        return Carbon::now(config('app.timezone', 'UTC'))->setTimezone(self::timezone());
    }

    public static function format(
        ?DateTimeInterface $date,
        string $format = 'M j, Y - g:i:s A T',
    ): ?string {
        if ($date === null) {
            return null;
        }

        $local = Carbon::instance($date)->setTimezone(self::timezone());
        $zoneToken = '#';
        $zone = self::timezone() === 'Asia/Manila' ? 'PHT' : $local->format('T');

        return str_replace($zoneToken, $zone, $local->format(str_replace('T', $zoneToken, $format)));
    }

    public static function scopeKey(?User $scope): string
    {
        if ($scope === null || SchoolHeadScope::isWholeSchool($scope)) {
            return 'whole-school';
        }

        return implode('-', SchoolHeadScope::scopesFor($scope));
    }

    public static function filename(
        string $title,
        string $year,
        string $scope,
        string $extension,
        ?int $timestamp = null,
    ): string {
        $slug = static fn (string $value): string => trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $value), '-');

        $date = Carbon::createFromTimestamp($timestamp ?? self::now()->getTimestamp(), self::timezone());

        return 'MMSC-'.$slug($title).'-'.$year.'-'.$slug($scope).'-'.$date->format('Y-m-d').'.'.$extension;
    }
}
