<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Super Administrator's own ground: backups, security policy, security
 * incidents, and the record of what each rollover run created.
 *
 * **This is the IT owner's portal, not a second Administrator.** Everything
 * here is infrastructure the school runs on — the database's own safety net,
 * the sign-in rules, and the record of a security event. Accounts, roles,
 * school configuration and the fee schedule stay in the Admin portal and are
 * reached from here by link, never rebuilt: one implementation, two entrances,
 * the same rule the walk-in intake and the E-Application sheet already follow.
 */
return new class extends Migration
{
    public function up(): void
    {
        /*
         * One row per backup run.
         *
         * The Admin portal's SystemHealth could only ever say whether *a*
         * backup marker existed. This is the table that makes the answer real —
         * when it ran, how big it was, whether the file is still there, and
         * whether anybody has verified it.
         *
         * `status` distinguishes `completed` from `verified` deliberately: a
         * file that exists is not the same as a file somebody has confirmed
         * restores, and a backup nobody has ever tested is the classic way a
         * school discovers it has none.
         */
        Schema::create('system_backups', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();          // BK-26-0001
            $table->string('kind')->default('manual');      // manual | scheduled
            $table->string('status')->default('pending');   // pending|completed|verified|failed
            $table->string('disk')->default('local');
            $table->string('path')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->string('driver')->nullable();           // pgsql | sqlite …
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        /*
         * What each year-end rollover created.
         *
         * **Recorded so a run can be reversed as DATA, never re-decided as an
         * academic outcome.** The candidacy ids a run produced are stored so a
         * corrupted or duplicated run can be undone precisely — and nothing
         * else. Reversing removes candidacies the run created and that nobody
         * has acted on; a family that has already confirmed, or a learner
         * already enrolled for next year, is left alone, because that is a
         * decision somebody made rather than an artefact of a bad run.
         */
        Schema::create('rollover_runs', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();          // RR-26-0001
            $table->string('from_academic_year');
            $table->string('to_academic_year');
            $table->unsignedInteger('created_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->json('candidate_ids')->nullable();
            $table->foreignId('run_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('reversed_at')->nullable();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reverse_reason')->nullable();
            $table->unsignedInteger('reversed_count')->default(0);

            $table->timestamps();
        });

        /*
         * The school's sign-in rules.
         *
         * One row. The Admin portal's Security screen reports non-compliance —
         * "sensitive roles without two-factor" — but nothing anywhere *set* the
         * rule it was reporting against. This is that missing half.
         */
        Schema::create('security_policies', function (Blueprint $table) {
            $table->id();

            // Reported against, not enforced: this system has no second-factor
            // challenge to enforce with. The distinction is stated on screen.
            $table->boolean('require_2fa_for_privileged')->default(true);

            // Genuinely enforced — see App\Http\Controllers\Auth\AuthController.
            $table->unsignedSmallInteger('failed_login_threshold')->nullable();
            $table->unsignedSmallInteger('session_timeout_minutes')->nullable();
            $table->unsignedSmallInteger('password_min_length')->nullable();
            $table->boolean('password_requires_upper')->default(true);
            $table->boolean('password_requires_number')->default(true);

            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        /*
         * A security incident, and whether it is a personal-data breach.
         *
         * **A security alert is not automatically a breach**, and this table
         * keeps the two apart: `notifiable` is nullable, because "nobody has
         * decided yet" is a real and common state, and the decision is a
         * reasoned human act — never a severity threshold firing by itself.
         *
         * `discovered_at` is separate from `created_at` on purpose: the clock a
         * regulator cares about starts when the school *knew*, not when
         * somebody got round to typing it in.
         *
         * This is the one place the "Security is a filter over the audit trail,
         * not a second store" rule is deliberately excepted — an incident has a
         * lifecycle (containment, investigation, resolution) that a filtered
         * view of an append-only log cannot carry.
         */
        Schema::create('security_incidents', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();          // SI-26-0001
            $table->string('type');
            $table->string('severity')->default('info');    // info | warning | critical
            $table->string('status')->default('open');      // open|investigating|contained|resolved|closed

            $table->timestamp('discovered_at');
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reporter_name')->nullable();

            $table->text('description');
            $table->text('affected_scope')->nullable();     // what data / whose

            $table->text('containment_action')->nullable();
            $table->text('resolution')->nullable();

            // Null = not yet assessed. Never defaulted to false: "we decided it
            // is not notifiable" and "nobody has looked" are different facts.
            $table->boolean('notifiable')->nullable();
            $table->text('notifiability_reason')->nullable();
            $table->timestamp('notifiability_decided_at')->nullable();
            $table->foreignId('notifiability_decided_by')->nullable()->constrained('users')->nullOnDelete();

            // What the school did about reporting it. The system documents and
            // supports; it never files anything with a regulator itself.
            $table->string('notification_status')->nullable();
            $table->text('notification_note')->nullable();

            $table->timestamps();

            $table->index(['status', 'discovered_at']);
        });

        /* Append-only history. An incident's story is evidence; overwriting a
         * status field would lose when each thing was actually known. */
        Schema::create('security_incident_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('security_incident_id')->constrained()->cascadeOnDelete();
            $table->string('kind');           // status | note | containment | notifiability
            $table->text('summary');
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        /*
         * Failed sign-in tracking, so the lockout threshold above can be a rule
         * rather than a number on a screen. Reset on a successful sign-in.
         */
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedSmallInteger('failed_login_attempts')->default(0)->after('last_login_at');
            $table->timestamp('last_failed_login_at')->nullable()->after('failed_login_attempts');
        });

        if (DB::getDriverName() === 'pgsql') {
            foreach ([
                'system_backups', 'rollover_runs', 'security_policies',
                'security_incidents', 'security_incident_events',
            ] as $table) {
                DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['failed_login_attempts', 'last_failed_login_at']);
        });

        Schema::dropIfExists('security_incident_events');
        Schema::dropIfExists('security_incidents');
        Schema::dropIfExists('security_policies');
        Schema::dropIfExists('rollover_runs');
        Schema::dropIfExists('system_backups');
    }
};
