<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Settings — the school-wide rules every other module reads.
 *
 * **SETTINGS DEFINES RULES; IT DOES NOT PERFORM OPERATIONS.** Nothing here
 * assesses a peso, moves a learner, or clears an office. It says when the
 * school year runs, when each enrollment window is open, which documents a
 * grade level owes, and which notices the school sends — and the Registrar,
 * Adviser, Accounting and family modules consume those answers to do their own
 * work. A Settings table that started deciding outcomes would become the
 * "control everything" module this shape exists to avoid.
 *
 * **The config file stays the default; a row here is an override.** Every value
 * below already had a home in `config/mmsc.php`, and with these tables empty
 * the system behaves exactly as it did. That is deliberate: a school that has
 * not opened Settings yet must not find its academic year unset.
 *
 * **No DepEd order number is stored or hard-coded anywhere in this module.**
 * The Basic Education Enrollment Policy is reissued periodically — DepEd Order
 * No. 017, s. 2025 replaced the 2018 issuance the earlier mockups cited — so a
 * system built around a specific order goes quietly stale. These tables record
 * the school's *dates and requirements*, which is what actually drives
 * behaviour, and leave the citation to whoever writes the memo.
 */
return new class extends Migration
{
    public function up(): void
    {
        /*
         * One row per school year. `status` is the coarse lifecycle and
         * deliberately has only three values: an EOSY_CLOSING state was
         * considered and dropped, because end-of-year already has a workflow of
         * its own (enrollment_candidates) and a second global mode would be one
         * more thing every screen has to understand.
         */
        Schema::create('school_years', function (Blueprint $table) {
            $table->id();
            $table->string('academic_year')->unique();   // '2026-2027'
            $table->string('status')->default('planning'); // planning | active | closed

            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();

            /*
             * Senior High runs three terms; everything below finalizes once a
             * year. Only the first two boundaries are stored — the third term
             * ends when the school year does, and storing it twice invites the
             * two to disagree.
             */
            $table->date('term_1_ends_on')->nullable();
            $table->date('term_2_ends_on')->nullable();

            $table->date('eosy_starts_on')->nullable();
            $table->date('eosy_ends_on')->nullable();

            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
        });

        /*
         * When a family may act. The Parent and Student portals ask one
         * question of this table — "is this window open right now?" — and the
         * answer is DERIVED from the dates on every read, never stored: a
         * cached OPEN/CLOSED flag is wrong the morning a window turns over, and
         * would need a scheduled job to stay true.
         *
         * No money lives here. The mockup tied a discount to Early Registration
         * and a surcharge to Late Enrollment; assessments, discounts and
         * surcharges belong to Accounting, which reads these dates like anyone
         * else.
         */
        Schema::create('enrollment_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_year_id')->constrained()->cascadeOnDelete();
            $table->string('period_key');   // reservation | re_enrollment | regular | late
            $table->date('opens_on')->nullable();
            $table->date('closes_on')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['school_year_id', 'period_key']);
        });

        /*
         * Which documents a learner owes, by grade level and applicant type.
         *
         * A null `grade_level` means every grade, and a null `applicant_type`
         * means every applicant — so the common case is one row, not twelve.
         * This is a *configuration of requirements*, not an enrollment-status
         * engine: it says what is asked for, and the admission, import and
         * document-request modules each decide what to do about a missing one.
         */
        Schema::create('document_requirements', function (Blueprint $table) {
            $table->id();
            $table->string('doc_key');
            $table->string('grade_level')->nullable();
            $table->string('applicant_type')->nullable(); // new | transferee | continuing
            $table->boolean('is_required')->default(true);
            $table->timestamps();

            $table->unique(['doc_key', 'grade_level', 'applicant_type'], 'document_requirements_scope_unique');
        });

        /*
         * Whether a given notice is sent at all. Deliberately a flat list of
         * on/off switches rather than a workflow builder — the school needs to
         * be able to stop a reminder going out, not to compose new ones.
         */
        Schema::create('notification_settings', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key')->unique();
            $table->boolean('enabled')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            foreach (['school_years', 'enrollment_periods', 'document_requirements', 'notification_settings'] as $table) {
                DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_settings');
        Schema::dropIfExists('document_requirements');
        Schema::dropIfExists('enrollment_periods');
        Schema::dropIfExists('school_years');
    }
};
