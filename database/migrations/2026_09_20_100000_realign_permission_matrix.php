<?php

use App\Models\Capability;
use App\Models\RolePermission;
use Illuminate\Database\Migrations\Migration;

/**
 * Re-points the permission matrix at the roles the system actually has.
 *
 * **The matrix had drifted away from the portals.** It was keyed by display
 * labels from an earlier design — `Cashier`, `Teacher`, `Principal` — none of
 * which is a role in `mmsc.roles`. The portals those people actually sign in to
 * are `accounting`, `adviser` and `school_head`, so the grid was describing a
 * staffing model the application no longer had, and nothing it said could be
 * checked against anything.
 *
 * Keyed by the **portal role key** from here on. That is the value `User.role`
 * holds and the value the `role` middleware gates on, so a row in this table
 * now names something real.
 *
 * **The capability list is also the one the school can actually reason about.**
 * Eleven rows covering the work the system does, rather than a flag per button:
 * a matrix nobody can read is a matrix nobody checks, and this one is meant to
 * be read.
 *
 * The defaults below encode the separation of duties the whole application is
 * built on — most visibly that **Admin has no grade, promotion or rollover
 * access at all**, and that the Adviser's reach is `own` rather than `full`.
 */
return new class extends Migration
{
    /**
     * capability => [label, description, [role => level]]
     *
     * Levels: full | own | view | none.
     */
    private const MATRIX = [
        'student_records' => [
            'Student records',
            'The learner master list, the record drawer, and edits to it.',
            ['admin' => 'view', 'registrar' => 'full', 'adviser' => 'own', 'accounting' => 'view', 'school_head' => 'view', 'guidance' => 'view', 'library' => 'view', 'canteen' => 'none'],
        ],
        'admission' => [
            'Admission review',
            'The application pipeline, from screening through to enrollment.',
            ['admin' => 'view', 'registrar' => 'full', 'adviser' => 'none', 'accounting' => 'view', 'school_head' => 'view', 'guidance' => 'none', 'library' => 'none', 'canteen' => 'none'],
        ],
        'documents' => [
            'Documents and records transfer',
            'Requirement checklists, document requests, and school-to-school transfers.',
            ['admin' => 'view', 'registrar' => 'full', 'adviser' => 'view', 'accounting' => 'none', 'school_head' => 'view', 'guidance' => 'none', 'library' => 'none', 'canteen' => 'none'],
        ],
        'grades' => [
            'Grades',
            'Recording a term result. Admin is deliberately none — a mark is an academic judgement, and a correction goes Adviser → Registrar.',
            ['admin' => 'none', 'registrar' => 'view', 'adviser' => 'own', 'accounting' => 'none', 'school_head' => 'view', 'guidance' => 'none', 'library' => 'none', 'canteen' => 'none'],
        ],
        'promotion' => [
            'Promotion decisions',
            'Submitting and approving what a learner achieved at the end of a cycle.',
            ['admin' => 'none', 'registrar' => 'full', 'adviser' => 'own', 'accounting' => 'none', 'school_head' => 'full', 'guidance' => 'none', 'library' => 'none', 'canteen' => 'none'],
        ],
        'accounting' => [
            'Assessments and payments',
            'Drawing an assessment, taking a payment, issuing a receipt.',
            ['admin' => 'view', 'registrar' => 'view', 'adviser' => 'none', 'accounting' => 'full', 'school_head' => 'view', 'guidance' => 'none', 'library' => 'none', 'canteen' => 'own'],
        ],
        'clearance' => [
            'Clearance sign-off',
            'Each office signs its own row. The Registrar consolidates; the School Head signs last.',
            ['admin' => 'view', 'registrar' => 'view', 'adviser' => 'own', 'accounting' => 'own', 'school_head' => 'full', 'guidance' => 'own', 'library' => 'own', 'canteen' => 'own'],
        ],
        'eosy_rollover' => [
            'Year-end rollover',
            'Closing the year and creating next year\'s candidacies. The Registrar\'s screen — Admin does not run it.',
            ['admin' => 'none', 'registrar' => 'full', 'adviser' => 'none', 'accounting' => 'none', 'school_head' => 'view', 'guidance' => 'none', 'library' => 'none', 'canteen' => 'none'],
        ],
        'user_accounts' => [
            'User accounts',
            'Creating staff accounts, and locking, suspending or re-inviting any account.',
            ['admin' => 'full', 'registrar' => 'none', 'adviser' => 'none', 'accounting' => 'none', 'school_head' => 'none', 'guidance' => 'none', 'library' => 'none', 'canteen' => 'none'],
        ],
        'system_settings' => [
            'System configuration',
            'School identity, academic structure, fee rates, and the operating calendar.',
            ['admin' => 'full', 'registrar' => 'own', 'adviser' => 'none', 'accounting' => 'none', 'school_head' => 'view', 'guidance' => 'none', 'library' => 'none', 'canteen' => 'none'],
        ],
        'audit_logs' => [
            'Audit log',
            'The append-only record of who did what. Every office can see its own actions.',
            ['admin' => 'full', 'registrar' => 'view', 'adviser' => 'own', 'accounting' => 'own', 'school_head' => 'view', 'guidance' => 'own', 'library' => 'own', 'canteen' => 'own'],
        ],
    ];

    public function up(): void
    {
        // The old rows named roles that do not exist. Rather than translating
        // them, the matrix is rewritten from the definition above — the
        // previous levels described a different set of offices and carrying
        // them across would preserve decisions nobody made about roles nobody
        // has.
        RolePermission::query()->delete();
        Capability::query()->delete();

        $sort = 0;

        foreach (self::MATRIX as $key => [$label, $description, $levels]) {
            Capability::create([
                'key' => $key,
                'label' => $label,
                'description' => $description,
                'sort_order' => ++$sort,
            ]);

            foreach ($levels as $role => $level) {
                RolePermission::create([
                    'role' => $role,
                    'capability_key' => $key,
                    'level' => $level,
                ]);
            }
        }
    }

    public function down(): void
    {
        RolePermission::query()->delete();
        Capability::query()->delete();
    }
};
