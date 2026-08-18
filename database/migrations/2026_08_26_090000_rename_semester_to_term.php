<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * MMSC runs terms, not semesters.
 *
 * Senior High completes **three terms** in a school year, each with its own
 * final grades and its own clearance round; Elementary and Junior High still
 * finalize once. The system briefly modelled Senior High as two semesters,
 * which was wrong in both name and count — so the column is renamed and the
 * two stored values are remapped onto the new vocabulary.
 *
 * `sem1` → `term1` and `sem2` → `term2` rather than `term3`: a record written
 * as the second of two cycles is the second cycle, and promoting it to the last
 * of three would silently declare a school year over that has a term left in it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->renameColumn('semester', 'term');
        });

        Schema::table('learner_imports', function (Blueprint $table) {
            $table->renameColumn('semester', 'term');
        });

        foreach (['sem1' => 'term1', 'sem2' => 'term2'] as $was => $now) {
            DB::table('students')->where('term', $was)->update(['term' => $now]);
            DB::table('learner_imports')->where('term', $was)->update(['term' => $now]);
            DB::table('student_report_cards')->where('term', $was)->update(['term' => $now]);
        }

        // The School Head's sign-off records the cycle it covers in the shared
        // `checklist` JSON, so those carry the old vocabulary too.
        foreach (DB::table('student_clearances')->where('department', 'school_head')->get() as $row) {
            $checklist = json_decode((string) $row->checklist, true);

            if (! is_array($checklist) || ! isset($checklist['cycle'])) {
                continue;
            }

            $mapped = ['sem1' => 'term1', 'sem2' => 'term2'][$checklist['cycle']] ?? null;

            if ($mapped === null) {
                continue;
            }

            $checklist['cycle'] = $mapped;

            DB::table('student_clearances')->where('id', $row->id)
                ->update(['checklist' => json_encode($checklist)]);
        }
    }

    public function down(): void
    {
        foreach (['term1' => 'sem1', 'term2' => 'sem2', 'term3' => 'sem2'] as $was => $now) {
            DB::table('students')->where('term', $was)->update(['term' => $now]);
            DB::table('learner_imports')->where('term', $was)->update(['term' => $now]);
            DB::table('student_report_cards')->where('term', $was)->update(['term' => $now]);
        }

        Schema::table('learner_imports', function (Blueprint $table) {
            $table->renameColumn('term', 'semester');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->renameColumn('term', 'semester');
        });
    }
};
