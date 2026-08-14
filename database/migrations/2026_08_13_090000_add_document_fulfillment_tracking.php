<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What the Registrar needs to monitor a Temporarily Enrolled learner through to
 * Officially Enrolled.
 *
 * The deferral itself was already tracked (`to_follow_deadline`) — what was
 * missing is the paper trail around it: who set the deadline and when, who
 * received the document over the counter, and every reminder that went out.
 * A submission deadline that can be moved without a record is not a deadline.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_documents', function (Blueprint $table) {
            // The deadline is the Registrar's promise to the family, so it
            // carries an author. Changes are additionally written to the audit
            // log — this column only ever holds the current owner.
            $table->foreignId('to_follow_deadline_set_by')->nullable()->after('to_follow_deadline')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('to_follow_deadline_set_at')->nullable()->after('to_follow_deadline_set_by');

            // Receipt is distinct from verification-at-screening: this is the
            // hard copy arriving at the counter after enrollment already began.
            $table->timestamp('received_at')->nullable()->after('verified_by');
            $table->foreignId('received_by')->nullable()->after('received_at')
                ->constrained('users')->nullOnDelete();

            // The Registrar may hold the physical document and have no scanner
            // to hand. That is a legitimate receipt, but the record must say so
            // rather than imply a digital copy exists on file.
            $table->boolean('received_without_copy')->default(false)->after('received_by');

            // Drives the automatic reminder cadence, mirroring how
            // `admission_applications.last_reminder_day` guards the expiry one.
            $table->integer('last_reminder_day')->nullable()->after('received_without_copy');
            $table->timestamp('last_reminder_sent_at')->nullable()->after('last_reminder_day');
        });

        Schema::table('students', function (Blueprint $table) {
            // Conversion to Officially Enrolled is an explicit Registrar act,
            // so it is stamped on the learner record and not merely inferred
            // from the admission application's own `enrolled_at`.
            $table->timestamp('officially_enrolled_at')->nullable()->after('enrollment_status');
            $table->foreignId('officialized_by')->nullable()->after('officially_enrolled_at')
                ->constrained('users')->nullOnDelete();
        });

        Schema::create('document_reminders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('admission_application_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('admission_document_id')->nullable()->constrained()->nullOnDelete();

            // Denormalised on purpose: a reminder is a record of what was said
            // at the time. The deadline may move afterwards, the document may
            // be received and cleared — the sent message must not change with it.
            $table->string('student_name');
            $table->string('doc_key');
            $table->string('document_name');
            $table->date('deadline_at')->nullable();
            $table->string('document_status')->nullable();

            $table->string('recipient_name')->nullable();
            $table->string('recipient_email')->nullable();

            $table->string('reminder_type')->default('manual');  // manual | automatic
            $table->string('delivery_status')->default('pending'); // pending | sent | failed
            $table->text('general_note')->nullable();
            $table->text('failure_reason')->nullable();

            $table->timestamp('sent_at')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['student_id', 'sent_at']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "document_reminders" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('document_reminders');

        Schema::table('students', function (Blueprint $table) {
            $table->dropConstrainedForeignId('officialized_by');
            $table->dropColumn('officially_enrolled_at');
        });

        Schema::table('admission_documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('to_follow_deadline_set_by');
            $table->dropConstrainedForeignId('received_by');
            $table->dropColumn([
                'to_follow_deadline_set_at',
                'received_at',
                'received_without_copy',
                'last_reminder_day',
                'last_reminder_sent_at',
            ]);
        });
    }
};
