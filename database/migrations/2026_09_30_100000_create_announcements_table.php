<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The one announcements table, replacing four separate fixtures.
 *
 * Before this, "announcements" existed four times and was real none of them:
 * the Registrar's tab carried fixture learner names with no record behind them,
 * the Adviser's rendered an honest empty state because there was nothing to
 * read, the Student and Parent portals each hardcoded six invented notices with
 * fabricated authors and dates, and the public site's card was static markup.
 * A family could read a notice nobody wrote.
 *
 * **STATUS IS DERIVED, NOT STORED.** Draft / Scheduled / Published is computed
 * from `publish_on` and `show_until` against now, the same rule
 * `EnrollmentPeriod` already follows for OPEN / SCHEDULED / CLOSED and the same
 * reason: a stored status is wrong the morning a window turns over, and needs a
 * job whose only purpose is to fix a fact the dates already carry.
 *
 * **VISIBILITY IS A SET, NOT A PLACE.** One notice can be posted to the website,
 * the family portals and the staff bulletin at once; storing three copies is how
 * the four fixtures came to disagree in the first place.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();

            $table->string('headline');
            $table->text('message');

            // Shares the calendar's taxonomy — see SchoolCalendarDate::TYPES.
            $table->string('category');

            /*
             * Which audiences this reaches: any of `website`, `family`,
             * `staff`. A set rather than one column, because the whole point is
             * that one notice serves several surfaces from one row.
             */
            $table->json('visibility');

            $table->date('publish_on')->nullable();
            $table->date('show_until')->nullable();
            $table->boolean('pinned')->default(false);

            /*
             * Public disk, deliberately unlike the admission documents. An
             * announcement attachment is meant to be read by anybody it is
             * published to; it does not belong on the same storage as a PSA
             * birth certificate.
             */
            $table->json('attachments')->nullable();

            /*
             * An announcement MAY point at a calendar entry — "Deadline: PEAC
             * voucher list submission" wants to be both — but neither creates
             * the other. Composing a notice never silently writes a date into
             * the school calendar.
             */
            $table->foreignId('school_calendar_date_id')->nullable()
                ->constrained('school_calendar_dates')->nullOnDelete();

            $table->string('academic_year')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['publish_on', 'show_until']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "announcements" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
