<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The three document workflows, which are three different things wearing
 * similar words.
 *
 *   Learner request   a family asks MMSC for a document about their own child
 *   Outbound          MMSC asks another school for a record (learner joining)
 *   Inbound           another school asks MMSC for a record (learner leaving)
 *
 * Direction is always read from MMSC's own position, which is why Outbound is
 * MMSC *sending a request* rather than MMSC sending records. Getting that
 * backwards is the single easiest way to make the whole module unreadable, so
 * the two school-to-school directions share one table and one `direction`
 * column rather than living in two tables that could drift.
 *
 * Both request tables keep their event log in a separate table rather than a
 * JSON column: a follow-up on a record request is evidence of what the school
 * did and when, and evidence belongs in rows that can be queried, counted and
 * ordered — not in a blob that has to be decoded to be believed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_requests', function (Blueprint $table) {
            $table->id();

            // Human-facing, allocated in a locking transaction like every other
            // sequence in this system (reference codes, O.R. numbers): a
            // request the family quotes down the phone cannot have duplicates.
            $table->string('reference')->unique();

            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('requester_role');   // student | parent | registrar
            $table->string('requester_name');

            $table->string('document_key');     // see mmsc.documents.catalog
            $table->string('document_label');   // snapshotted — a renamed catalog
            // entry must not silently retitle a request already in the queue

            $table->string('purpose');
            $table->unsignedSmallInteger('copies')->default(1);
            $table->text('note')->nullable();

            /*
             * The workflow this request is in.
             *
             *   submitted  logged, clearance not yet satisfied (offices still
             *              to sign) — the honest resting state while the
             *              clearance module does not exist yet
             *   on_hold    at least one required office is Uncleared
             *   processing clearance satisfied (or none required); Registrar
             *              is preparing the document
             *   ready      printed and signed, waiting at the counter
             *   claimed    handed over, and to whom
             *   cancelled  withdrawn before release
             */
            $table->string('status')->default('submitted');

            // A snapshot of the clearance picture at the moment the status
            // last moved, so the family's card can explain *why* it is held
            // without every page load re-deriving seven offices per request.
            // Recomputed on every transition — never trusted as the source of
            // truth, which is always `student_clearances`.
            $table->json('clearance_snapshot')->nullable();

            /*
             * SF10 only. The portal does not offer a copy count for a permanent
             * record — it collects the receiving school, because that is what
             * a school-to-school transfer actually needs. Null on every other
             * document.
             */
            $table->boolean('school_to_school')->default(false);
            $table->string('receiving_school')->nullable();
            $table->string('receiving_contact')->nullable();
            $table->string('receiving_email')->nullable();
            $table->string('transfer_reason')->nullable();
            $table->string('preferred_method')->nullable();

            // Set once the Registrar turns a family's SF10 request into a real
            // school-to-school transfer, so the two stop being separate facts.
            $table->foreignId('record_request_id')->nullable();

            // Override & Issue: an exception, not a shortcut. Everything about
            // it is recorded because that is the only thing that makes it
            // acceptable — who, when, why, and what was overridden.
            $table->foreignId('overridden_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('overridden_at')->nullable();
            $table->text('override_reason')->nullable();
            $table->json('override_holds')->nullable();

            $table->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('released_at')->nullable();
            $table->string('released_to')->nullable();  // Student | Parent | Authorized Representative

            $table->timestamp('claimed_at')->nullable();

            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();

            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['student_id', 'status']);
        });

        Schema::create('document_request_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('document_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();

            // Denormalised on purpose. The log says what was true when it was
            // written; a staff member who later leaves, or a document renamed
            // in config, must not rewrite history by their absence.
            $table->string('actor_name')->nullable();
            $table->string('event');            // machine key, e.g. filed | held | released
            $table->text('description');        // what the family/Registrar reads

            // Family-visible or Registrar-only. An override reason belongs in
            // the audit trail without being narrated to the family verbatim.
            $table->boolean('visible_to_family')->default(true);

            $table->timestamps();

            $table->index(['document_request_id', 'created_at']);
        });

        Schema::create('school_record_requests', function (Blueprint $table) {
            $table->id();

            $table->string('reference')->unique();

            // outbound = MMSC is requesting FROM another school (learner
            // joining us). inbound = another school is requesting FROM MMSC
            // (learner leaving us). Always MMSC's perspective.
            $table->string('direction');

            // Nullable: an inbound request can arrive for a learner who left
            // years ago and may need matching by hand before it is linked.
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->string('learner_name');
            $table->string('learner_level')->nullable();

            $table->string('school_name');
            $table->string('school_address')->nullable();
            $table->string('contact_person')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();

            // Which records are being asked for — see mmsc.documents.transfer_documents.
            $table->json('documents');

            $table->string('reason')->nullable();       // outbound only
            $table->string('method')->nullable();       // how it travels
            $table->text('notes')->nullable();

            /*
             * Outbound: draft → sent → awaiting_response → follow_up_due →
             *           escalated → received → verified → closed
             * Inbound:  received → verification → clear_to_release |
             *           blocked → preparing → transmitted → acknowledged → closed
             *
             * One column, two vocabularies, because a status only ever means
             * something within its own direction and mixing them into a single
             * shared list would produce states that cannot occur.
             */
            $table->string('status');

            $table->timestamp('sent_at')->nullable();
            $table->timestamp('next_followup_at')->nullable();
            $table->unsignedSmallInteger('followup_count')->default(0);
            $table->timestamp('last_followup_at')->nullable();

            $table->timestamp('received_at')->nullable();       // inbound: letter arrived
            $table->timestamp('record_received_at')->nullable(); // outbound: record arrived
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('transmitted_at')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('closed_at')->nullable();

            // The receiving school's official request letter (inbound), or the
            // record we eventually received (outbound). Private disk both ways.
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();

            $table->string('released_to')->nullable();
            $table->string('release_method')->nullable();
            $table->text('release_note')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['direction', 'status']);
            $table->index(['direction', 'next_followup_at']);
        });

        Schema::create('school_record_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('school_record_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('actor_name')->nullable();
            $table->string('event');
            $table->text('description');

            // How the contact was made, for the follow-up log the Registrar
            // has to be able to show: "we called on the 19th, they promised
            // Friday" is the whole value of chasing a record.
            $table->string('channel')->nullable();
            $table->string('outcome')->nullable();

            $table->timestamps();

            $table->index(['school_record_request_id', 'created_at']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "document_requests" ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE "document_request_events" ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE "school_record_requests" ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE "school_record_events" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('school_record_events');
        Schema::dropIfExists('school_record_requests');
        Schema::dropIfExists('document_request_events');
        Schema::dropIfExists('document_requests');
    }
};
