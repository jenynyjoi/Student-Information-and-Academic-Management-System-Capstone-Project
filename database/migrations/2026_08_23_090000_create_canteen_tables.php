<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Canteen: accounts, the counter till, and the clearance it signs.
 *
 * **THE CANTEEN'S BOUNDARY WITH ACCOUNTING IS NOT THE LIBRARY'S**, and the
 * difference is deliberate rather than an inconsistency.
 *
 * The Library may never record a payment: it assesses a lost book once and
 * Accounting collects. The Canteen genuinely operates a counter — it rings up
 * meals and takes cash for them all day — so payments and top-ups *are* canteen
 * transactions, and a till that could not record them would not be a till. What
 * the Canteen still may not do is exactly what the Library may not:
 *
 *   - **edit or settle anything in Accounting's ledger.** Correcting a posted
 *     transaction and waiving an unpaid balance both leave this module as a
 *     request, decided by Accounting (`canteen_adjustment_requests`).
 *   - **decide that a debt is forgiven.** An unpaid balance escalates into the
 *     shared `accounting_charges` ledger — `origin = 'canteen'`, the second
 *     origin that table was built to carry — and only Accounting settles it.
 *     The settlement writes back a canteen payment carrying the Accounting
 *     reference, which is the whole "payment recorded → canteen balance
 *     updates → clearance opens" loop.
 *
 * So: the Canteen keeps its own operating book, Accounting keeps the school's,
 * and the two meet at exactly two points — an escalated balance and a decided
 * adjustment. Neither can rewrite the other's rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        /*
         | One canteen account per learner per school year.
         |
         | `type` decides what a balance *means*, which is the rule the
         | clearance turns on:
         |
         |   charge   the learner eats now and the family settles later; a
         |            positive balance is a real school receivable
         |   prepaid  the family loads credit first; a negative balance is
         |            money the school is holding, not money it is owed
         */
        Schema::create('canteen_accounts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('academic_year');

            $table->string('type')->default('charge'); // charge | prepaid
            $table->string('status')->default('active'); // active | closed

            /*
             * How far a charge account may run before the counter refuses.
             * Nullable, falling back to `mmsc.canteen.credit_limit`, which is
             * itself nullable — a school that sets no limit gets none, rather
             * than one a developer picked. An operating rule, deliberately
             * separate from the clearance rule.
             */
            $table->unsignedInteger('credit_limit')->nullable();

            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'academic_year']);
            $table->index(['academic_year', 'type']);
        });

        /*
         | The till. One row per counter event.
         |
         | There is no `balance` column anywhere in this module. The balance is
         | summed from these rows every time it is asked for — the same
         | "counted, never stored" rule the Accounting charge ledger follows,
         | and for the same reason: void one mis-rung meal and a stored running
         | total disagrees with the tape, with nothing to say which is right.
         */
        Schema::create('canteen_transactions', function (Blueprint $table) {
            $table->id();

            $table->string('ticket_no')->unique(); // CT-26-00001
            $table->foreignId('canteen_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('academic_year');

            /*
             * charge | payment | topup | refund | adjustment
             *
             * The first four are counter operations the Canteen posts itself.
             * **`adjustment` is not** — it is written only when Accounting
             * approves a correction or a waiver, which is what keeps a
             * cashier at the canteen from writing off a balance.
             */
            $table->string('kind');

            $table->string('particular');

            // Always stored positive. Which way it moves the balance is decided
            // by `kind`, so a sign error cannot silently invert a transaction.
            $table->unsignedInteger('amount');

            $table->string('payment_mode')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('transacted_at');

            /*
             * Set when this row came from Accounting settling an escalated
             * balance, so the canteen tape can be read back against the
             * school's own record — the "Accounting Reference: ACC-26-XXXX"
             * the module spec asks each synchronised transaction to retain.
             */
            $table->foreignId('accounting_charge_id')->nullable()->constrained()->nullOnDelete();
            $table->string('accounting_reference')->nullable();

            // Voided rows are kept. A cancelled ticket is still evidence a
            // ticket was issued, and deleting it leaves a gap in a numbered
            // series with nothing to explain it.
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason')->nullable();

            $table->timestamps();

            $table->index(['canteen_account_id', 'voided_at']);
            $table->index(['student_id', 'kind']);
            $table->index(['academic_year', 'transacted_at']);
        });

        /*
         | The two things the Canteen must ask for rather than do.
         |
         | A `correction` fixes a transaction posted wrongly; a `waiver` writes
         | off a balance the school has decided not to collect. Both are
         | Accounting's call, and both land as an `adjustment` transaction on
         | approval so the canteen tape shows what happened and why.
         */
        Schema::create('canteen_adjustment_requests', function (Blueprint $table) {
            $table->id();

            $table->string('reference')->unique(); // CA-26-0001
            $table->foreignId('canteen_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('canteen_transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->string('academic_year');

            $table->string('kind'); // correction | waiver
            $table->unsignedInteger('amount');
            $table->text('reason');

            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('status')->default('pending'); // pending | approved | declined
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();

            // Who authorised a write-off. A waiver is above the Cashier's own
            // authority, so the record names the approver rather than only the
            // person who typed it — same rule as an Accounting charge waiver.
            $table->string('authority')->nullable();
            $table->string('authority_reference')->nullable();

            $table->timestamps();

            $table->index(['status', 'kind']);
            $table->index(['student_id', 'status']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "canteen_accounts" ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE "canteen_transactions" ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE "canteen_adjustment_requests" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('canteen_adjustment_requests');
        Schema::dropIfExists('canteen_transactions');
        Schema::dropIfExists('canteen_accounts');
    }
};
