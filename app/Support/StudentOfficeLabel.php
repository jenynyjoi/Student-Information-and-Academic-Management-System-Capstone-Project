<?php

namespace App\Support;

use App\Models\StudentClearance;

final class StudentOfficeLabel
{
    public static function for(string $department): string
    {
        return StudentClearance::departments()[$department] ?? ucfirst($department);
    }
}
