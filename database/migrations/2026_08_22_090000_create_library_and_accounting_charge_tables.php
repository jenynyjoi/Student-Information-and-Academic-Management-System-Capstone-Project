<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Library module, and the Accounting charge ledger it posts into.
 *
 * THE ONE RULE THESE FIVE TABLES EXIST TO ENFORCE: **the Library manages
 * materials, Accounting manages money.** A lost book is two separate facts —
 * that a learner owes the school a book (Library), and that a peso amount was
 * assessed and may or may not have been paid (Accounting). Collapsing them
 * would give the school a second financial ledger maintained by somebody who
 * does not take payments, and the two would disagree within a term.
 *
 * So `library_accountabilities` carries the *obligation* and
 * `accounting_charges` carries the *money*, linked one-to-one and no more. The
 * librarian can raise an assessment; only Accounting can receipt it; and the
 * Library reads back a status it cannot write.
 *
 * `accounting_charges` / `accounting_charge_payments` are deliberately
 * **general-purpose and owned by Accounting**, not library-specific. They carry
 * an `origin` discriminator so the Canteen — the other office that will need to
 * post a charge — lands in the same ledger rather than growing a third one.
 * This is the first piece of a real enrolled-student ledger, which the school
 * does not otherwise have yet (admission payments hang off an *application*,
 * not a `students` row, and cannot serve).
 */
return new class extends Migration
{
    public function up(): void
    {
        /*
         | The catalog. One row per *physical copy*, which is what an accession
         | number identifies in a school library — two copies of the same title
         | are two accessions, and only one of them is the one a learner has.
         */
        Schema::create('library_materials', function (Blueprint $table) {
            $table->id();

            $table->string('accession_no')->unique();
            $table->string('title');
            $table->string('author')->nullable();
            $table->string('category')->nullable();

            /*
             * What it costs to replace this copy. Nullable on purpose: a school
             * that has not set a replacement value for a title must not have
             * one invented for it. A declaration against a material with no
             * value recorded becomes a non-monetary accountability — the
             * learner still owes the book, no peso figure is asserted.
             */
            $table->unsignedInteger('replacement_value')->nullable();

            // available | on_loan | lost | damaged | withdrawn
            $table->string('status')->default('available');

            $table->timestamps();

            $table->index(['status', 'title']);
        });

        Schema::create('library_loans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('library_material_id')->constrained()->cascadeOnDelete();
            $table->string('academic_year');

            $table->date('borrowed_at');
            $table->date('due_at');
            $table->timestamp('returned_at')->nullable();

            /*
             * borrowed | returned | lost | damaged
             *
             * **Overdue is not a stored status.** It is `borrowed` plus a due
             * date in the past, derived at read time — the same "counted, never
             * stored" rule the Enrollment Status counters follow. A stored
             * overdue flag is a second copy of a fact that goes stale at
             * midnight and needs a scheduled job to be true.
             */
            $table->string('status')->default('borrowed');

            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('remarks')->nullable();

            $table->timestamps();

            $table->index(['student_id', 'status']);
            $table->index(['status', 'due_at']);
        });

        /*
         | A Library Accountability: one unresolved responsibility a learner has
         | to the library. This is the thing the clearance actually reads —
         | never the loan directly, because a loan is a record of an event and
         | an accountability is a record of something still owed.
         */
        Schema::create('library_accountabilities', function (Blueprint $table) {
            $table->id();

            $table->string('reference')->unique(); // LA-26-0001
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('library_loan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('academic_year');

            // overdue | unreturned | lost | damaged | replacement
            $table->string('kind');

            // Administrative wording. This is the line the Registrar and the
            // family are shown, so it says what is owed and nothing else.
            $table->string('description');

            /*
             * outstanding | resolved | waived
             *
             * Read `LibraryAccountability::isOutstanding()` rather than this
             * column: for a monetary accountability the answer belongs to
             * Accounting, and the librarian must not be able to close one by
             * editing a status here.
             */
            $table->string('status')->default('outstanding');

            $table->text('details')->nullable();

            $table->foreignId('raised_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('resolution_reason')->nullable();

            $table->timestamps();

            $table->index(['student_id', 'status']);
            $table->index(['kind', 'status']);
        });

        /*
         | ACCOUNTING'S LEDGER. Not the Library's.
         |
         | A charge is posted by whichever office assessed it and settled only
         | by Accounting. `origin` says who raised it so the raising office can
         | read its own charges back without being able to touch the money.
         */
        Schema::create('accounting_charges', function (Blueprint $table) {
            $table->id();

            $table->string('reference')->unique(); // CHG-26-00001
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('academic_year');

            // library | canteen | registrar — which office assessed this.
            $table->string('origin');
            $table->unsignedBigInteger('origin_id')->nullable();

            $table->string('description');
            $table->unsignedInteger('amount');

            /*
             * There is no `status` column, and no `amount_paid` column.
             *
             * Both are derived from the payment rows — see
             * `AccountingCharge::status()`. A stored balance is the classic
             * ledger bug: it is a running total of another table, and the
             * moment a payment is voided the two disagree with no way to tell
             * which is right.
             */
            $table->timestamp('waived_at')->nullable();
            $table->foreignId('waived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('waiver_reason')->nullable();
            $table->string('waiver_authority')->nullable();

            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason')->nullable();

            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['student_id', 'origin']);
            $table->index(['origin', 'origin_id']);
        });

        Schema::create('accounting_charge_payments', function (Blueprint $table) {
            $table->id();

            /*
             * A separate receipt series from admission's `OR-`. Two tables
             * allocating from one series would eventually collide, and a
             * receipt book with a duplicate number is an audit problem — the
             * same reason the numbers are locked when allocated at all.
             */
            $table->string('or_number')->unique(); // MR-26-00001

            $table->foreignId('accounting_charge_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount');
            $table->string('method');
            $table->string('reference_no')->nullable();
            $table->string('remarks')->nullable();

            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at');

            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason')->nullable();

            $table->timestamps();

            $table->index(['accounting_charge_id', 'voided_at']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "library_materials" ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE "library_loans" ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE "library_accountabilities" ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE "accounting_charges" ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE "accounting_charge_payments" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_charge_payments');
        Schema::dropIfExists('accounting_charges');
        Schema::dropIfExists('library_accountabilities');
        Schema::dropIfExists('library_loans');
        Schema::dropIfExists('library_materials');
    }
};
