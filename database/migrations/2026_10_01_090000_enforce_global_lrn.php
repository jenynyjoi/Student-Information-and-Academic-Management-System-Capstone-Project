<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Normalise legacy values before the constraint is added. The update
        // is deliberately portable across PostgreSQL and SQLite; the
        // migration must not depend on a database-specific regexp function.
        foreach (DB::table('students')->select(['id', 'lrn'])->whereNotNull('lrn')->get() as $student) {
            $lrn = preg_replace('/\D+/', '', trim((string) $student->lrn));

            DB::table('students')->where('id', $student->id)->update([
                'lrn' => $lrn === '' ? null : $lrn,
            ]);
        }

        $missing = DB::table('students')
            ->whereNull('lrn')
            ->pluck('id')
            ->all();

        if ($missing !== []) {
            throw new RuntimeException(
                'Cannot enforce students.lrn NOT NULL: missing LRN on student id(s) '.implode(', ', $missing).'.'
            );
        }

        $duplicates = DB::table('students')
            ->select('lrn')
            ->groupBy('lrn')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('lrn')
            ->all();

        if ($duplicates !== []) {
            $details = collect($duplicates)->map(function (string $lrn): string {
                $ids = DB::table('students')->where('lrn', $lrn)->pluck('id')->implode(', ');

                return $lrn.' (student ids: '.$ids.')';
            })->implode('; ');

            throw new RuntimeException(
                'Cannot enforce global LRN uniqueness. Reconcile duplicate value(s): '.$details.'.'
            );
        }

        Schema::table('students', function (Blueprint $table) {
            $table->string('lrn')->nullable(false)->change();
            $table->unique('lrn', 'students_lrn_unique');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique('students_lrn_unique');
            $table->string('lrn')->nullable()->change();
        });
    }
};
