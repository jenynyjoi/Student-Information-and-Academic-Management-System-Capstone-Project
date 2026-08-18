<?php

use App\Support\Strand;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Store the strand acronym, everywhere.
 *
 * `students.strand` and `sections.strand` were written as lowercase slugs
 * (`stem`, `industrial-arts`) by the admission form, and the SF1-SHS import
 * would have written DepEd's longhand. Neither is what a school says: a record,
 * a section name and a class list all read STEM, ABM, HUMSS, ICT.
 *
 * `Strand::matches()` already normalises at every comparison, so nothing was
 * broken by the mixture — but leaving three spellings of one value in the
 * database means every future reader has to remember to normalise, and one of
 * them eventually will not.
 *
 * A value that resolves to no configured strand is left exactly as it is. It is
 * either a strand the school has since stopped offering or a typo, and both are
 * facts worth keeping visible rather than overwriting with a guess.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['students', 'sections'] as $table) {
            $values = DB::table($table)->whereNotNull('strand')->distinct()->pluck('strand');

            foreach ($values as $value) {
                $code = Strand::normalise($value);

                if ($code === null || $code === $value) {
                    continue;
                }

                DB::table($table)->where('strand', $value)->update(['strand' => $code]);
            }
        }
    }

    public function down(): void
    {
        // Deliberately irreversible. The old spellings carried no information
        // the code does not, and restoring a mixture of slugs and longhand
        // would only re-create the ambiguity this removed.
    }
};
