<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What a family can ask the school to change, and the gate on their first login.
 *
 * Students and parents never mutate the learner record directly. DepEd matches a
 * learner on name, birth date and LRN, so a typo there follows the child through
 * every form for the rest of their schooling — those fields are the Registrar's
 * to change, on evidence. Both tables here are therefore *requests*: a ticket
 * carrying what was asked, why, and the document that backs it, which the
 * Registrar approves or rejects. Neither table ever writes to `students` itself.
 *
 * The tickets are also the audit trail. Once decided they are never edited or
 * deleted — the snapshot of what the record said at the time, the file that was
 * produced, the decision and its author all stay exactly as they were.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // A generated credential is a delivery mechanism, not a password:
            // it travelled through an inbox in plain text and the Registrar who
            // issued it could read it. It buys exactly one session, and
            // `EnsurePasswordChanged` spends it on the change-password screen.
            $table->boolean('must_change_password')->default(false)->after('status');
            $table->timestamp('password_changed_at')->nullable()->after('must_change_password');
        });

        Schema::table('students', function (Blueprint $table) {
            /*
             * Whether this family keeps a Parent Portal login.
             *
             * Mandatory through Elementary — the guardian is the only party the
             * school can transact with — and optional from Junior High up, where
             * the learner has their own account and may be the one actually
             * using the portal. Null means "not asked yet", which is distinct
             * from a family that was asked and declined, so the band default in
             * `mmsc.admission.portal_accounts` still applies until they answer.
             *
             * It lives on the learner rather than the application because the
             * choice is only offered *after* enrollment: before that there is no
             * portal to opt out of, and the admission tracking portal is itself
             * reached through the guardian's Google account.
             */
            $table->boolean('parent_portal_opt_in')->nullable()->after('parent_user_id');
        });

        Schema::create('data_correction_requests', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();

            // Which portal it came from. Both may request a correction on the
            // same learner, and the Registrar needs to know who is asking.
            $table->string('requester_role');           // student | parent
            $table->string('requester_name');

            $table->string('field_key');                // see DataCorrectionRequest::FIELDS

            // The record as it stood when the ticket was raised. Snapshotted,
            // not read live at review time: if the Registrar corrects the field
            // by another route in the meantime, the reviewer has to see that the
            // request was written against a different value than it now holds.
            $table->text('current_value')->nullable();
            $table->text('requested_value');
            $table->text('reason');

            // Mandatory supporting evidence, on the private disk — these are
            // PSA birth certificates and government IDs, never public storage.
            $table->string('document_path');
            $table->string('document_name');
            $table->string('document_mime')->nullable();
            $table->unsignedInteger('document_size')->nullable();

            $table->string('status')->default('pending'); // pending | approved | rejected

            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();

            // Required on rejection so the family is told what to fix, and kept
            // on approval for the rare case the Registrar annotates one.
            $table->text('decision_note')->nullable();

            // What was actually written to the learner record on approval. Not
            // assumed to equal `requested_value` — the Registrar may accept the
            // correction while normalising the spelling or casing.
            $table->text('applied_value')->nullable();

            $table->timestamps();

            // The "one open ticket per field" rule is enforced in the model, but
            // this is the index that makes checking it cheap.
            $table->index(['student_id', 'field_key', 'status']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('section_transfer_requests', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('requester_role');
            $table->string('requester_name');

            // Where the learner was when they asked. Snapshotted for the same
            // reason as `current_value` above, and because an approved transfer
            // moves them — without this the ticket could not say where from.
            $table->foreignId('from_section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->foreignId('to_section_id')->constrained('sections')->cascadeOnDelete();
            $table->string('from_section_label')->nullable();
            $table->string('to_section_label');

            $table->text('reason');

            $table->string('status')->default('pending'); // pending | approved | rejected

            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();

            $table->timestamps();

            $table->index(['student_id', 'status']);
            $table->index(['status', 'created_at']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "data_correction_requests" ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE "section_transfer_requests" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('section_transfer_requests');
        Schema::dropIfExists('data_correction_requests');

        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('parent_portal_opt_in');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['must_change_password', 'password_changed_at']);
        });
    }
};
