<?php

namespace App\Support;

final class StudentText
{
    public static function uppercase(?string $value): ?string
    {
        return $value === null ? null : mb_strtoupper($value);
    }
}
