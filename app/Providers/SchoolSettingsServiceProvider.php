<?php

namespace App\Providers;

use App\Support\AcademicTerm;
use App\Support\SchoolCalendar;
use App\Support\SecurityPolicy;
use Illuminate\Support\ServiceProvider;

/**
 * Folds what Settings decided back into `config('mmsc.*')`, once per request.
 *
 * **Why this exists rather than a hundred edits.** `config('mmsc.academic_year')`
 * is read from over a hundred call sites across presenters, controllers, models
 * and exporters, and `mmsc.academic_terms.term_*_ends_at` from
 * {@see AcademicTerm}. Rewriting every one of them to ask
 * {@see SchoolCalendar} instead would be a wide, mechanical change with a real
 * chance of missing one — and a missed call site is a screen quietly filed
 * under the wrong school year, which is the kind of bug nobody notices until a
 * learner is on the wrong register.
 *
 * Resolving it at the bottom instead means the Registrar setting the active
 * year in Settings moves the whole application at once, and every existing call
 * site keeps working untouched.
 *
 * **It costs no query.** {@see SchoolCalendar} caches the settings picture and
 * the settings models invalidate it on write, so this is a local cache read.
 *
 * **A row overrides config; the absence of one leaves it alone.** The `??=`
 * shape matters: with no active school year configured, `mmsc.academic_year`
 * keeps whatever the config file said, and a school that has never opened
 * Settings sees exactly the behaviour it always had.
 */
class SchoolSettingsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Console commands that build the schema must not query it first.
        if ($this->app->runningInConsole() && $this->isSchemaCommand()) {
            return;
        }

        $year = SchoolCalendar::activeAcademicYear();

        if (filled($year)) {
            config(['mmsc.academic_year' => $year]);
        }

        $terms = SchoolCalendar::termBoundaries();

        /*
         * Only overwrite a boundary the school actually set. AcademicTerm reads
         * null as "nobody has told us when the terms end" and says so on screen
         * rather than asserting a term it invented — writing a null over a
         * configured env value would take that answer away.
         */
        if (filled($terms['term1'] ?? null)) {
            config(['mmsc.academic_terms.term_1_ends_at' => $terms['term1']]);
        }

        if (filled($terms['term2'] ?? null)) {
            config(['mmsc.academic_terms.term_2_ends_at' => $terms['term2']]);
        }

        /*
         * The session timeout the Super Administrator set, folded into the
         * framework's own lifetime — the same trick the academic year uses, and
         * for the same reason: the setting has to reach code that never asked
         * about it. Left alone when unset, so `SESSION_LIFETIME` still governs.
         */
        $timeout = SecurityPolicy::sessionTimeoutMinutes();

        if ($timeout !== null) {
            config(['session.lifetime' => $timeout]);
        }
    }

    /**
     * Whether this is a command that creates or destroys the schema, and so
     * cannot depend on it already existing.
     */
    private function isSchemaCommand(): bool
    {
        $command = (string) ($_SERVER['argv'][1] ?? '');

        foreach (['migrate', 'db:wipe', 'schema:dump', 'package:discover', 'config:cache', 'config:clear'] as $prefix) {
            if (str_starts_with($command, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
