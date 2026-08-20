<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The enrolled-learner financial ledger — the half of Accounting that did not
 * exist.
 *
 * Until now the only real money in this system hung off an *application*
 * (`admission_assessments` / `admission_payments`) or off a non-tuition charge
 * another office raised (`accounting_charges`). Neither can answer "what does
 * this enrolled learner owe the school this year?", which is the question the
 * Student Ledger, Record Payment, Daily Collection and Financial Clearance
 * screens all turn on, and the question `AccountingClearance` has to answer
 * before the Registrar's clearance matrix means anything.
 *
 * THERE IS NO `student_financial_profiles` TABLE, DELIBERATELY. A learner
 * enrolled in a school year *is* their own financial profile — a row asserting
 * "this learner exists for this year" would be a second copy of `students`,
 * kept in step by hand. "Assessment Pending" is therefore the **absence** of a
 * `student_assessments` row, exactly as a missing `student_clearances` row
 * already reads as Pending for all seven offices. Batch import consequently
 * needs no accounting write at all: the learner appears in the Cashier's
 * assessment queue by existing, and no peso figure is invented on their behalf.
 *
 * NOTHING ABOUT A BALANCE IS STORED ANYWHERE HERE. Totals derive from the line
 * items, paid amounts derive from live (non-voided) allocations, and the
 * balance is the difference — the same "counted, never stored" rule
 * `AccountingCharge` and the Canteen tape already follow. Void one receipt and
 * a stored running total disagrees with the paper, with nothing to say which
 * is right.
 *
 * WHY PAYMENTS DO NOT REACH `accounting_charges`. A library or canteen charge
 * already has its own settlement path (`accounting_charge_payments`, the `MR-`
 * series) that the Library and Canteen modules read back live. Letting a second
 * table also pay one down would create exactly the duplicate ledger this whole
 * arrangement exists to prevent. `student_payments` therefore settles
 * *assessment* liabilities only; the Student Ledger screen unions the two for
 * display, and Record Payment routes each liability to the endpoint that owns
 * it.
 */
return new class extends Migration
{
    public function up(): void
    {
        /*
         | One assessment per learner per school year — the school's own bill,
         | as against the admission assessment that got them through the door.
         |
         | Deliberately mirrors `admission_assessments`' discipline: the figures
         | are a SNAPSHOT taken when the assessment was drawn up, never
         | re-derived from `mmsc.fees` on read. A signed fee agreement that
         | restated itself the next time the school changed its rates would not
         | be a fee agreement.
         */
        Schema::create('student_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('academic_year');

            // Snapshotted, not read through the relation: a learner moved to
            // another grade mid-year must not restate what they were assessed.
            $table->string('grade_level');
            $table->string('strand')->nullable();

            $table->string('payment_plan');

            // Subsidy is recorded on the assessment rather than derived from
            // the learner, because it is a claim the school accepted for THIS
            // year against a certificate with its own reference.
            $table->string('subsidy_type')->nullable();
            $table->unsignedInteger('subsidy_amount')->default(0);
            $table->string('subsidy_reference')->nullable();

            /*
             | draft     — being prepared; not yet the learner's bill
             | finalized — issued; this is what the family owes
             | voided    — drawn up in error, superseded, kept for audit
             |
             | A draft contributes nothing to a balance or a clearance. Only
             | finalizing turns an assessment into money owed, which is what
             | keeps a half-typed bill out of the Registrar's clearance matrix.
             */
            $table->string('status')->default('draft');

            $table->foreignId('assessed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason')->nullable();

            $table->text('notes')->nullable();
            $table->timestamps();

            // One live assessment per learner per year. A voided one stays on
            // the table, so this is enforced in PHP rather than as a unique
            // index that would refuse the replacement.
            $table->index(['student_id', 'academic_year']);
            $table->index(['academic_year', 'status']);
        });

        /*
         | The line items. THE LEDGER IS LINE-ITEM BASED ON PURPOSE — a single
         | "total assessed" figure cannot say which liability a payment settled,
         | and DepEd's own private-school reporting distinguishes tuition from
         | miscellaneous fees, so collapsing them loses a distinction the school
         | has to report on anyway.
         |
         | `label` is snapshotted beside `category` for the same reason
         | `student_subject_grades.subject_name` is: the fee catalog is config,
         | a school renames a fee between years, and an item that read its name
         | live would silently restate what a family was billed for.
         */
        Schema::create('student_assessment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_assessment_id')->constrained()->cascadeOnDelete();

            // tuition | miscellaneous | other | discount
            $table->string('category');
            $table->string('label');
            $table->text('note')->nullable();

            /*
             | ALWAYS POSITIVE. Which way an item moves the total is decided by
             | its category, never by the sign of the amount — the same rule the
             | canteen tape follows, and for the same reason: a minus sign that
             | slipped into an amount would silently invert a line.
             */
            $table->unsignedInteger('amount');

            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('student_assessment_id');
        });

        /*
         | A receipt. One row per payment taken at the window, against a
         | learner's assessment liabilities.
         |
         | Separate from `admission_payments` because the workflows genuinely
         | differ — an admission payment gates `payment_cleared` on an
         | application and an enrolled learner has no application — but drawing
         | from the same `OR-` receipt book, because a school issues one series
         | of official receipts and two tables allocating from one series is how
         | a duplicate O.R. number happens.
         */
        Schema::create('student_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('academic_year');

            $table->string('or_number')->unique();
            $table->unsignedInteger('amount');
            $table->string('method');
            $table->string('reference_no')->nullable();
            $table->text('remarks')->nullable();

            $table->timestamp('paid_at');
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();

            // Which cashier session this was taken in. Nullable so a payment is
            // never refused for want of an open drawer — reconciliation is a
            // control over the day's cash, not over whether a parent may pay.
            $table->foreignId('cashier_drawer_session_id')->nullable();

            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason')->nullable();

            $table->timestamps();

            $table->index(['student_id', 'voided_at']);
            $table->index(['academic_year', 'paid_at']);
        });

        /*
         | Which liability each peso of a receipt went against.
         |
         | This is what makes the ledger auditable rather than a running total:
         | the Cashier picks the liability being settled, so assessment → payment
         | → receipt → remaining balance is a chain somebody can follow, and
         | "₱2,000 received" can never sit against a learner with nothing to say
         | whether it was tuition or the miscellaneous fee.
         |
         | Targets an assessment ITEM, not a category — two "Other school fee"
         | lines are two separate liabilities and a payment settles one of them.
         */
        Schema::create('student_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_assessment_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount');
            $table->timestamps();

            $table->index('student_payment_id');
            $table->index('student_assessment_item_id');
        });

        /*
         | The cashier's drawer for one day.
         |
         | Opening float, what the system says was collected, what was actually
         | counted, and the variance between them — which is the entire point of
         | a reconciliation and the one figure a supervisor reads. Collected is
         | never stored: it is summed from the receipts belonging to the session,
         | so voiding one moves the expected figure rather than leaving the
         | drawer reconciled against money the school no longer has.
         */
        Schema::create('cashier_drawer_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('business_date');

            $table->unsignedInteger('opening_float')->default(0);
            $table->timestamp('opened_at');

            // open | closed | submitted | reviewed
            $table->string('status')->default('open');

            $table->unsignedInteger('counted_cash')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->text('closing_notes')->nullable();

            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();

            $table->timestamps();

            // One open drawer per cashier per day.
            $table->index(['user_id', 'business_date']);
            $table->index(['business_date', 'status']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "student_assessments" ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE "student_assessment_items" ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE "student_payments" ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE "student_payment_allocations" ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE "cashier_drawer_sessions" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cashier_drawer_sessions');
        Schema::dropIfExists('student_payment_allocations');
        Schema::dropIfExists('student_payments');
        Schema::dropIfExists('student_assessment_items');
        Schema::dropIfExists('student_assessments');
    }
};
