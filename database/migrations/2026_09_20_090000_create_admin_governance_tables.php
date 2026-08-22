<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admin governance — the school's identity, its academic structure, and its
 * fee schedule.
 *
 * **ADMIN GOVERNS THE SYSTEM; IT DOES NOT OPERATE THE DEPARTMENTS.** Everything
 * here is a *rule other modules read*: who the school is on a DepEd form, which
 * grades it offers and how big a section may be, and what a year costs. Nothing
 * here enrols a learner, posts a grade, takes a payment or signs a clearance —
 * the Registrar, Adviser and Accounting portals do that, reading these values.
 *
 * That boundary is why three things the earlier Admin mockup carried have no
 * table here and never will: grade overrides (a correction is the Adviser's to
 * request and the Registrar's to authorise), enrollment overrides and clearance
 * overrides (the School Head's exception queue already does this properly), and
 * daily collections/refunds (Accounting's ledger owns money end to end).
 *
 * **`config/mmsc.php` stays the default; a row is an override.** Same rule the
 * settings tables follow — with these empty the system behaves exactly as it
 * did, so a school that has not opened Admin does not find its fee table blank.
 */
return new class extends Migration
{
    public function up(): void
    {
        /*
         * Who the school is. One row — a school has one identity, and a table
         * that could hold two would eventually be asked which is real.
         *
         * These are the values the DepEd exporters write into their header
         * cells (SF1, SF5, the Class Master List). They lived in `.env` before,
         * which meant a school could not correct its own division code without
         * a deploy.
         */
        Schema::create('school_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('deped_school_id')->nullable();
            $table->string('region')->nullable();
            $table->string('division')->nullable();
            $table->string('district')->nullable();
            $table->string('curriculum')->nullable();
            $table->text('address')->nullable();
            $table->string('contact_number')->nullable();
            $table->string('email')->nullable();

            /*
             * Who signs the school's own printed forms. Left blank on purpose:
             * a name invented on a signature line is worse than the template's
             * own placeholder, so the exporters leave the blank alone until the
             * school fills these in.
             */
            $table->string('registrar_name')->nullable();
            $table->string('principal_name')->nullable();

            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        /*
         * Which grades the school offers, and how big a section of each may be.
         *
         * **Structure only.** Admin says a Grade 7 section may hold up to 40;
         * the Registrar creates the section, names it, assigns the adviser and
         * places the learners. Admin putting individual children into sections
         * is exactly the separation of duties this split exists to keep.
         */
        Schema::create('grade_level_settings', function (Blueprint $table) {
            $table->id();
            $table->string('grade_level')->unique();   // 'Grade 1' … 'Grade 12'
            $table->string('band');                    // elem | jhs | shs
            $table->boolean('is_offered')->default(true);
            $table->unsignedSmallInteger('max_section_size')->nullable();
            $table->timestamps();
        });

        /*
         * What a year costs, per school year.
         *
         * **Configuration, not assessment.** These are the rates Accounting's
         * assessors read when they draw up a learner's bill; nothing here bills
         * anybody. `AdmissionAssessor` and `StudentAssessor` keep the
         * arithmetic and take the numbers from here — the same "rates in
         * config, arithmetic in Support" split those classes already followed,
         * with the rates now editable by the school instead of by a deploy.
         *
         * `category` mirrors the shape `mmsc.fees` already had, so the override
         * slots straight in: `tuition` keyed by grade, `other_fees` keyed by
         * band, `subsidy` keyed by its own name.
         */
        Schema::create('fee_settings', function (Blueprint $table) {
            $table->id();
            $table->string('academic_year');
            $table->string('category');   // tuition | other_fees | subsidy
            $table->string('scope_key');  // 'Grade 7' | 'jhs' | 'esc'
            $table->decimal('amount', 12, 2);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['academic_year', 'category', 'scope_key'], 'fee_settings_scope_unique');
        });

        if (DB::getDriverName() === 'pgsql') {
            foreach (['school_profiles', 'grade_level_settings', 'fee_settings'] as $table) {
                DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_settings');
        Schema::dropIfExists('grade_level_settings');
        Schema::dropIfExists('school_profiles');
    }
};
