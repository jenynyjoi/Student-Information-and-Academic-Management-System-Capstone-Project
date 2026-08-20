<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Where a learner's record, and each of their document requirements, actually
 * came from — admission, batch import, or (later) entered by hand.
 *
 * Existing screens had started inferring this from an absence — no
 * `admission_application_id` meant "not admission" — which is fragile the
 * moment a second non-admission path exists (batch import already is one) and
 * says nothing useful once a third one does. Both tables get an explicit
 * `source` column instead, matching the discipline `StudentSubjectGrade` and
 * `AdmissionApplication.is_walk_in` already follow elsewhere: a fact worth
 * showing to the Registrar is a fact worth storing, not re-deriving.
 *
 * Every row that exists today was created by exactly one of two paths —
 * `AdmissionEnroller` (has an application) or `LearnerImporter` (does not) —
 * so the backfill is unambiguous.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('source')->default('admission')->after('admission_application_id');
        });

        Schema::table('admission_documents', function (Blueprint $table) {
            $table->string('source')->default('admission')->after('doc_key');
        });

        DB::table('students')
            ->whereNull('admission_application_id')
            ->update(['source' => 'import']);

        DB::table('admission_documents')
            ->whereNull('admission_application_id')
            ->whereNotNull('student_id')
            ->update(['source' => 'import']);
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('source');
        });

        Schema::table('admission_documents', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
};
