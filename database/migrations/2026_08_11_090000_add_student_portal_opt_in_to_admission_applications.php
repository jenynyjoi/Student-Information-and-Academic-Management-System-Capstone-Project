<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Whether the JHS/SHS applicant wants the learner to have their own login.
 *
 * Deliberately nullable rather than defaulting to false: null means "the family
 * has not been asked yet", which is different from "they said no", and only the
 * first of those should fall back to the school's default in
 * `mmsc.admission.portal_accounts`. The Parent Portal is never optional, so
 * there is no matching column for it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_applications', function (Blueprint $table) {
            $table->boolean('student_portal_opt_in')->nullable()->after('parent_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('admission_applications', function (Blueprint $table) {
            $table->dropColumn('student_portal_opt_in');
        });
    }
};
