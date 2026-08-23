<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Capability;
use App\Models\FeeSetting;
use App\Models\GradeLevelSetting;
use App\Models\RolePermission;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * What the Administrator's portal renders.
 *
 * **ADMIN GOVERNS THE SYSTEM; IT IS NOT ANOTHER OPERATIONAL DEPARTMENT.** This
 * is the rule the whole module is shaped by. Admin owns accounts, roles, the
 * school's configuration, security and the audit trail — and *monitors* the
 * departments without doing their work. The Registrar operates records and
 * year-end, the Adviser operates grades, Accounting operates money.
 *
 * **What the earlier Admin mockup had and this deliberately does not**, each
 * because it belonged to somebody else:
 *
 * - **No collections, receivables, refunds or void receipts.** Accounting's
 *   ledger owns money end to end. Admin configures the *rates*; it never sees a
 *   day's till.
 * - **No grade overrides.** A correction is the Adviser's to request and the
 *   Registrar's to authorise, and it is audited there. An Admin who could edit
 *   a mark could change a child's record with no academic review at all.
 * - **No enrollment or clearance overrides.** The School Head's exception queue
 *   already does this properly — an approval that authorises rather than
 *   executes, with the reason on the record.
 * - **No year-end rollover.** EOSY runs Adviser → Registrar. It is the
 *   Registrar's screen and stays there.
 * - **No student-account creation.** A learner's account follows their learner
 *   record: the Registrar enrols or imports them, and provisioning issues the
 *   invitation. Admin handles the exception — resend, unlock, deactivate.
 * - **No placing learners into sections.** Admin sets the structure (which
 *   grades exist, how large a section may be); the Registrar creates sections
 *   and places children.
 *
 * The dashboard therefore carries system state only. Where a department's
 * figure genuinely helps Admin — how many learners are enrolled, say — it is a
 * read-only count that points at the module that owns it.
 */
final class AdminPortalPresenter
{
    /**
     * Every role the school actually has a portal for. Derived from
     * `mmsc.roles` rather than a second list, so a role added to the system
     * appears here without anybody remembering to.
     *
     * @return array<int, array<string, string>>
     */
    public static function portalRoles(): array
    {
        return collect((array) config('mmsc.roles', []))
            ->map(fn (array $meta, string $key) => [
                'key' => $key,
                'label' => (string) ($meta['label'] ?? $key),
                'tab' => (string) ($meta['tab'] ?? 'staff'),
            ])
            ->values()
            ->all();
    }

    /**
     * The Dashboard: system state, and nothing a department owns.
     *
     * @return array<string, mixed>
     */
    public static function dashboard(): array
    {
        $users = User::query()->get();
        $academicYear = (string) config('mmsc.academic_year', '');

        $staff = $users->filter(fn (User $u) => ! in_array($u->staff_title, ['Student', 'Parent'], true));

        return [
            'academic_year' => $academicYear,
            'stats' => [
                [
                    'key' => 'active_users',
                    'label' => 'Active user accounts',
                    'value' => $users->where('status', 'Active')->count(),
                    'sub' => $staff->count().' staff · '.$users->where('staff_title', 'Parent')->count().' parent',
                    'icon' => 'solar:users-group-two-rounded-bold',
                    'tileBg' => '#ede9fe', 'tileFg' => '#6d28d9',
                    'tab' => 'users',
                ],
                [
                    'key' => 'enrolled',
                    'label' => 'Active learners',
                    'value' => Student::query()
                        ->where('academic_year', $academicYear)
                        ->where('student_status', Student::ACTIVE)
                        ->count(),
                    // Read-only, and it says whose number it is. Admin watching
                    // the roster is monitoring; Admin editing it would be the
                    // Registrar's job done in the wrong portal.
                    'sub' => 'Maintained by the Registrar',
                    'icon' => 'solar:user-id-bold',
                    'tileBg' => '#eff6ff', 'tileFg' => '#0d4c8f',
                    'tab' => null,
                ],
                [
                    'key' => 'school_year',
                    'label' => 'Current school year',
                    'value' => $academicYear ?: 'Not set',
                    'sub' => 'Set in Registrar → Settings',
                    'icon' => 'solar:calendar-bold',
                    'tileBg' => '#f0fdf4', 'tileFg' => '#15803d',
                    'tab' => null,
                    'is_text' => true,
                ],
            ],
            'security' => self::security($users),
            'health' => SystemHealth::snapshot(),
        ];
    }

    /**
     * What the Administrator should actually look at — every item derived from
     * real account state, never a fixture.
     *
     * An empty list is a real and common answer, and the panel says so rather
     * than inventing work.
     *
     * @param  Collection<int, User>  $users
     * @return array<string, mixed>
     */
    public static function security($users = null): array
    {
        $users ??= User::query()->get();

        $locked = $users->where('status', 'Locked');
        $suspended = $users->where('status', 'Suspended');
        $pending = $users->where('status', 'Pending Activation');
        $neverSignedIn = $users->where('status', 'Active')->filter(fn (User $u) => $u->last_login_at === null);

        /*
         * Roles that hold something worth protecting — the offices that can
         * move a record, take money, or change what everybody else may do.
         *
         * Read from `mmsc.security.privileged_roles` rather than a second list
         * written here: this panel and the middleware that actually enforces
         * the second factor must not be able to disagree about who is covered.
         */
        $noMfa = $users->filter(fn (User $u) => TwoFactor::isRequiredRole($u) && ! TwoFactor::enrolled($u));

        $items = [];

        if ($locked->isNotEmpty()) {
            $items[] = self::alert(
                $locked->count().' locked '.self::plural($locked->count(), 'account'),
                $locked->pluck('name')->take(3)->implode(', '),
                'solar:lock-keyhole-bold', '#b91c1c', '#fef2f2', '#fecaca', 'users',
            );
        }

        if ($noMfa->isNotEmpty()) {
            $items[] = self::alert(
                $noMfa->count().' sensitive '.self::plural($noMfa->count(), 'account').' without two-factor',
                $noMfa->pluck('name')->take(3)->implode(', '),
                'solar:shield-cross-bold', '#a16207', '#fffbeb', '#fde68a', 'users',
            );
        }

        if ($pending->isNotEmpty()) {
            $items[] = self::alert(
                $pending->count().' '.self::plural($pending->count(), 'invitation').' not yet accepted',
                'Created but never activated — resend or deactivate',
                'solar:letter-unread-bold', '#0d4c8f', '#eff6ff', '#dbeafe', 'users',
            );
        }

        if ($suspended->isNotEmpty()) {
            $items[] = self::alert(
                $suspended->count().' suspended '.self::plural($suspended->count(), 'account'),
                $suspended->pluck('name')->take(3)->implode(', '),
                'solar:user-block-bold', '#475569', '#f8fafc', '#e2e8f0', 'users',
            );
        }

        if ($neverSignedIn->isNotEmpty()) {
            $items[] = self::alert(
                $neverSignedIn->count().' active '.self::plural($neverSignedIn->count(), 'account').' never signed in',
                'Active and unused — worth confirming they are still needed',
                'solar:user-cross-bold', '#475569', '#f8fafc', '#e2e8f0', 'users',
            );
        }

        return [
            'items' => $items,
            'counts' => [
                'locked' => $locked->count(),
                'suspended' => $suspended->count(),
                'pending' => $pending->count(),
                'no_mfa' => $noMfa->count(),
            ],
            // Permission and account changes, straight off the audit trail —
            // the security view is a filter over the log, not a second store.
            'recent' => AuditLog::query()
                ->whereIn('kind', ['account', 'permission', 'settings'])
                ->latest('created_at')
                ->limit(12)
                ->get()
                ->map(fn (AuditLog $log) => [
                    'when' => $log->created_at->format('M j · g:i A'),
                    'who' => $log->actor_name,
                    'action' => $log->action,
                    'subject' => $log->subject,
                    'severity' => $log->severity,
                ])
                ->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    private static function alert(string $title, string $sub, string $icon, string $fg, string $bg, string $border, string $tab): array
    {
        return compact('title', 'sub', 'icon', 'fg', 'bg', 'border', 'tab');
    }

    private static function plural(int $n, string $word): string
    {
        return $n === 1 ? $word : $word.'s';
    }

    /**
     * Accounts, split by what kind of account it is.
     *
     * **Staff and family accounts are separated because they are managed
     * differently.** A staff account is created here. A family account follows
     * a learner record — the Registrar enrols or imports the child and
     * provisioning issues the invitation — so what Admin does to one of those
     * is resend, unlock, or deactivate, never create.
     *
     * @return array<string, mixed>
     */
    public static function accounts(?User $viewer = null): array
    {
        $viewer ??= request()->user();

        /*
         * Accounts the viewer may not see are filtered out here rather than
         * hidden in the view. An Administrator does not receive the Super
         * Administrator's row at all — see App\Support\AdminScope for why the
         * concealment is real rather than cosmetic.
         */
        $users = User::query()
            ->orderBy('name')
            ->get()
            ->filter(fn (User $u) => AdminScope::canSeeRole($viewer, $u->role));

        $isFamily = fn (User $u) => in_array($u->staff_title, ['Student', 'Parent'], true)
            || in_array($u->role, ['student', 'parent'], true);

        return [
            'staff' => $users->reject($isFamily)->map(fn (User $u) => self::account($u, $viewer))->values()->all(),
            'family' => $users->filter($isFamily)->map(fn (User $u) => self::account($u, $viewer))->values()->all(),
            'statuses' => ['Active', 'Locked', 'Suspended', 'Pending Activation'],
            'staff_roles' => self::staffRoleOptions($viewer),
            'role_filters' => collect(self::portalRoles())
                ->filter(fn (array $r) => AdminScope::canSeeRole($viewer, $r['key']))
                ->pluck('label')->prepend('All roles')->values()->all(),
            'is_super' => AdminScope::isSuper($viewer),
            'scope_note' => AdminScope::scopeNote($viewer),
        ];
    }

    /** @return array<string, mixed> */
    public static function account(User $user, ?User $viewer = null): array
    {
        $viewer ??= request()->user();

        return [
            // Whether THIS viewer may act on THIS row. The buttons follow it,
            // and so does the endpoint — the view never decides authority.
            'manageable' => AdminScope::canManageAccount($viewer, $user),
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'title' => $user->staff_title ?: '—',
            'role' => $user->role,
            'role_label' => $user->role
                ? (string) config('mmsc.roles.'.$user->role.'.label', $user->role)
                : 'No portal access',
            'department' => $user->department ?: '—',
            'status' => $user->status,
            // Derived, never stored — a boolean alongside the timestamp would be
            // two answers to one question with no rule for which wins.
            'mfa' => TwoFactor::enrolled($user),
            'last_login' => self::formatWhen($user->last_login_at),
            'never_signed_in' => $user->last_login_at === null,
            // A family account is the exception path: it exists because a
            // learner record does, so it is invited and unlocked here, never
            // created here.
            'is_family' => in_array($user->staff_title, ['Student', 'Parent'], true)
                || in_array($user->role, ['student', 'parent'], true),
            'must_change_password' => (bool) $user->must_change_password,
        ];
    }

    /**
     * The roles Admin may create a staff account for — every portal role except
     * the family ones, plus the titled staff who hold no login at all.
     *
     * @return array<int, array<string, string>>
     */
    public static function staffRoleOptions(?User $viewer = null): array
    {
        return AdminScope::creatableRoles($viewer ?? request()->user(), self::portalRoles());
    }

    /**
     * The permission matrix.
     *
     * Deliberately a manageable grid rather than hundreds of fine-grained
     * flags: a matrix nobody can read is a matrix nobody checks. The
     * capabilities are the ones the system actually enforces somewhere, and the
     * roles are the portal roles that exist.
     *
     * @return array<string, mixed>
     */
    public static function permissions(?User $viewer = null): array
    {
        $viewer ??= request()->user();

        // An Administrator never receives the Super Administrator column, and
        // receives the Administrator column read-only: only a Super
        // Administrator re-permissions an Administrator.
        $roles = collect(AdminScope::visiblePermissionRoles($viewer, self::portalRoles()));

        $stored = RolePermission::query()->get()->groupBy('capability_key');

        return [
            'roles' => $roles->all(),
            'levels' => RolePermission::LEVELS,
            'rows' => Capability::orderBy('sort_order')->get()->map(function (Capability $capability) use ($roles, $stored) {
                $byRole = $stored->get($capability->key, collect())->keyBy('role');

                return [
                    'key' => $capability->key,
                    'label' => $capability->label,
                    'description' => $capability->description,
                    'levels' => $roles
                        ->mapWithKeys(fn (array $r) => [
                            $r['key'] => $byRole->get($r['label'])?->level
                                ?? $byRole->get($r['key'])?->level
                                ?? 'none',
                        ])
                        ->all(),
                ];
            })->values()->all(),
        ];
    }

    /**
     * School configuration — identity and academic structure.
     *
     * The school year and its terms are shown **read-only** here with a pointer
     * at Registrar → Settings. They are edited in one place, not two: a rule
     * with two editors is a rule with two answers.
     *
     * @return array<string, mixed>
     */
    public static function configuration(): array
    {
        $configured = GradeLevelSetting::query()->get()->keyBy('grade_level');
        $sectionCounts = Section::query()
            ->where('academic_year', config('mmsc.academic_year'))
            ->get()
            ->groupBy('grade_level')
            ->map->count();

        return [
            'profile' => SchoolGovernance::schoolProfile(),
            'profile_fields' => [
                ['key' => 'name', 'label' => 'School name', 'span' => 'full'],
                ['key' => 'deped_school_id', 'label' => 'DepEd school ID', 'span' => 'auto'],
                ['key' => 'curriculum', 'label' => 'Curriculum', 'span' => 'auto'],
                ['key' => 'region', 'label' => 'Region', 'span' => 'auto'],
                ['key' => 'division', 'label' => 'Division', 'span' => 'auto'],
                ['key' => 'district', 'label' => 'District', 'span' => 'auto'],
                ['key' => 'address', 'label' => 'Address', 'span' => 'full'],
                ['key' => 'contact_number', 'label' => 'Contact number', 'span' => 'auto'],
                ['key' => 'email', 'label' => 'Official email', 'span' => 'auto'],
                ['key' => 'registrar_name', 'label' => 'Registrar (signs forms)', 'span' => 'auto'],
                ['key' => 'principal_name', 'label' => 'Principal (signs forms)', 'span' => 'auto'],
            ],

            'grades' => collect(GradeLevelSetting::allGrades())->map(function (string $grade) use ($configured, $sectionCounts) {
                $row = $configured->get($grade);
                $band = GradeLevelSetting::bandFor($grade);

                return [
                    'grade_level' => $grade,
                    'band' => $band,
                    'band_label' => GradeLevelSetting::BAND_LABELS[$band],
                    'is_offered' => $row ? (bool) $row->is_offered : true,
                    'max_section_size' => $row?->max_section_size,
                    // Read-only. Admin sets the ceiling; the Registrar creates
                    // the sections and puts children in them.
                    'sections' => (int) ($sectionCounts[$grade] ?? 0),
                ];
            })->values()->all(),

            'capacity_bounds' => [
                'min' => (int) config('mmsc.sectioning.capacity_min', 20),
                'max' => (int) config('mmsc.sectioning.capacity_max', 30),
            ],

            // Read-only: the Registrar's calendar, shown so Admin can see it
            // without a second editor for it.
            'calendar' => [
                'academic_year' => SchoolCalendar::activeAcademicYear(),
                'terms' => SchoolCalendar::termBoundaries(),
                'term_based_grades' => array_values((array) config('mmsc.academic_terms.term_based_grades', [])),
            ],
        ];
    }

    /**
     * Fee configuration — rates only.
     *
     * Admin sets what a year costs. Accounting draws the assessment, applies it
     * to a learner and takes the money. A rate here has quoted nobody anything
     * until a Cashier issues an assessment against it, and the screen says so.
     *
     * @return array<string, mixed>
     */
    public static function fees(): array
    {
        $year = (string) config('mmsc.academic_year', '');
        $stored = FeeSetting::query()->where('academic_year', $year)->get();
        $byScope = $stored->keyBy(fn (FeeSetting $f) => $f->category.'|'.$f->scope_key);

        $row = function (string $category, string $scopeKey, string $label, ?float $configured) use ($byScope) {
            $set = $byScope->get($category.'|'.$scopeKey);

            return [
                'category' => $category,
                'scope_key' => $scopeKey,
                'label' => $label,
                'amount' => $set ? (float) $set->amount : null,
                // What the code falls back to when nothing is configured, shown
                // so the Registrar can see the school is running on a default
                // rather than on a figure anybody chose.
                'config_amount' => $configured,
                'is_configured' => $set !== null,
            ];
        };

        $tuition = collect(SchoolGovernance::offeredGrades())
            ->map(fn (string $grade) => $row(
                FeeSetting::TUITION, $grade, $grade,
                self::configFee("mmsc.fees.tuition.{$grade}"),
            ))->values()->all();

        $other = collect(GradeLevelSetting::BAND_LABELS)
            ->map(fn (string $label, string $band) => $row(
                FeeSetting::OTHER_FEES, $band, $label,
                self::configFee("mmsc.fees.other_fees.{$band}"),
            ))->values()->all();

        $subsidies = [
            $row(FeeSetting::SUBSIDY, 'esc', 'ESC grant (Junior High)', self::configFee('mmsc.fees.subsidies.esc')),
        ];

        return [
            'academic_year' => $year,
            'categories' => collect(FeeSetting::CATEGORY_LABELS)
                ->map(fn (string $label, string $key) => [
                    'key' => $key,
                    'label' => $label,
                    'note' => FeeSetting::CATEGORY_NOTES[$key] ?? '',
                ])->values()->all(),
            'tuition' => $tuition,
            'other_fees' => $other,
            'subsidies' => $subsidies,
            'configured_count' => $stored->count(),
        ];
    }

    private static function configFee(string $key): ?float
    {
        $value = config($key);

        return $value === null ? null : (float) $value;
    }

    /**
     * The audit trail. Append-only everywhere in the system — this reads it.
     *
     * @return array<string, mixed>
     */
    public static function auditLog(?string $kind = null, ?string $search = null): array
    {
        $query = AuditLog::query()->latest('created_at');

        if (filled($kind) && $kind !== 'All') {
            $query->where('kind', $kind);
        }

        if (filled($search)) {
            $term = '%'.mb_strtolower($search).'%';
            $query->where(function ($q) use ($term) {
                $q->whereRaw('lower(coalesce(action, \'\')) like ?', [$term])
                    ->orWhereRaw('lower(coalesce(subject, \'\')) like ?', [$term])
                    ->orWhereRaw('lower(coalesce(actor_name, \'\')) like ?', [$term]);
            });
        }

        return [
            'rows' => $query->limit(150)->get()->map(fn (AuditLog $log) => [
                'when' => $log->created_at->format('M j, Y · g:i A'),
                'who' => $log->actor_name,
                'role' => $log->actor_role ?: '—',
                'action' => $log->action,
                'subject' => $log->subject,
                'kind' => $log->kind,
                'severity' => $log->severity,
            ])->values()->all(),

            // Built from what the log actually holds, so a new module's entries
            // become filterable without anybody adding them to a list.
            'kinds' => AuditLog::query()
                ->select('kind')->distinct()->orderBy('kind')->pluck('kind')
                ->prepend('All')->values()->all(),
        ];
    }

    private static function formatWhen(?Carbon $when): string
    {
        if (! $when) {
            return 'Never signed in';
        }

        if ($when->isToday()) {
            return 'Today, '.$when->format('g:i A');
        }

        if ($when->isYesterday()) {
            return 'Yesterday, '.$when->format('g:i A');
        }

        return $when->format('j M Y, g:i A');
    }
}
