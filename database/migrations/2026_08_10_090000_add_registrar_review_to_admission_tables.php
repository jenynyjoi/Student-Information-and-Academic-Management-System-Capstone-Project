<?php

use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Registrar's side of admission.
 *
 * `status` stays the applicant-facing fact — draft vs. submitted — and the new
 * `review_status` carries the Registrar pipeline (Pending Review → … →
 * Officially Enrolled). Keeping them apart means the applicant's contract with
 * `apply-now` never shifts underneath a review action, and a resubmission can
 * re-open review without pretending the form was never submitted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_applications', function (Blueprint $table) {
            // See AdmissionApplication::REVIEW_STATUSES.
            $table->string('review_status')->nullable()->after('status');

            // Secondary badge, not a workflow state of its own: "Pending Review
            // — Resubmission" is pending_review + this flag.
            $table->boolean('resubmission')->default(false)->after('review_status');

            $table->timestamp('onsite_scheduled_at')->nullable();
            $table->timestamp('onsite_verified_at')->nullable();
            $table->timestamp('enrolled_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('registrar_remarks')->nullable();

            // Application validity — MMSC policy, not a DepEd rule. Both the
            // window and the reminder schedule come from config/mmsc.php.
            $table->timestamp('expires_at')->nullable();
            $table->unsignedSmallInteger('last_reminder_day')->nullable();

            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();

            // Portal accounts issued at Officially Enrolled.
            $table->foreignId('student_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('parent_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->index(['review_status', 'submitted_at']);
        });

        Schema::table('admission_documents', function (Blueprint $table) {
            // What the applicant said when deferring.
            $table->text('to_follow_reason')->nullable();
            $table->date('to_follow_expected_at')->nullable();

            // What the Registrar decided. The deadline is MMSC's official one
            // and is deliberately distinct from the applicant's expected date.
            $table->date('to_follow_deadline')->nullable();
            $table->text('to_follow_decline_reason')->nullable();
            $table->boolean('requires_affidavit')->default(false);

            // null | pending_submission | submitted | for_resubmission | verified
            $table->string('affidavit_status')->nullable();
            $table->string('affidavit_path')->nullable();
            $table->string('affidavit_original_name')->nullable();
            $table->text('affidavit_remarks')->nullable();

            $table->string('flag_reason')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
        });

        $this->backfill();
    }

    /**
     * Applications submitted before this migration have no review status, which
     * would leave them invisible to every queue filter — submitted, but nowhere.
     * Put them where they belong: at the front of the Registrar's desk, with the
     * validity clock counting from when they were actually submitted.
     */
    private function backfill(): void
    {
        $days = config('mmsc.admission.validity_days');

        AdmissionApplication::query()
            ->whereNotNull('submitted_at')
            ->whereNull('review_status')
            ->get()
            ->each(function (AdmissionApplication $application) use ($days) {
                $application->forceFill([
                    'review_status' => AdmissionApplication::REVIEW_PENDING,
                    'expires_at' => $days ? $application->submitted_at->copy()->addDays((int) $days) : null,
                ])->save();
            });

        // Deferrals recorded before the workflow existed carried only a boolean.
        AdmissionDocument::query()
            ->where('to_follow', true)
            ->where('status', AdmissionDocument::PENDING)
            ->update(['status' => AdmissionDocument::TO_FOLLOW_PENDING]);
    }

    public function down(): void
    {
        Schema::table('admission_documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn([
                'to_follow_reason', 'to_follow_expected_at', 'to_follow_deadline',
                'to_follow_decline_reason', 'requires_affidavit', 'affidavit_status',
                'affidavit_path', 'affidavit_original_name', 'affidavit_remarks',
                'flag_reason', 'verified_at',
            ]);
        });

        Schema::table('admission_applications', function (Blueprint $table) {
            $table->dropIndex(['review_status', 'submitted_at']);
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropConstrainedForeignId('student_user_id');
            $table->dropConstrainedForeignId('parent_user_id');
            $table->dropColumn([
                'review_status', 'resubmission', 'onsite_scheduled_at', 'onsite_verified_at',
                'enrolled_at', 'rejected_at', 'rejection_reason', 'registrar_remarks',
                'expires_at', 'last_reminder_day', 'reviewed_at',
            ]);
        });
    }
};
