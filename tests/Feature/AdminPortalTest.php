<?php

namespace Tests\Feature;

use App\Mail\AdmissionNotice;
use App\Mail\AdminPasswordReset;
use App\Mail\AdminSystemNotification;
use App\Models\AccountingCharge;
use App\Models\AuditLog;
use App\Models\Capability;
use App\Models\FeeSetting;
use App\Models\GradeLevelSetting;
use App\Models\NotificationSetting;
use App\Models\RolePermission;
use App\Models\SchoolProfile;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAssessment;
use App\Models\StudentPayment;
use App\Models\User;
use App\Support\AdminPortalPresenter;
use App\Support\SchoolCalendar;
use App\Support\SchoolGovernance;
use App\Support\SectioningPresenter;
use App\Support\StudentAssessor;
use App\Support\SystemHealth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * The Administrator portal.
 *
 * **ADMIN GOVERNS THE SYSTEM; IT IS NOT ANOTHER OPERATIONAL DEPARTMENT.** Most
 * of this file tests things Admin *cannot* do, because that is where the value
 * is: the boundary between governing and operating is the whole design, and a
 * boundary nothing enforces is a comment.
 *
 * The other half tests that what Admin configures actually reaches the modules
 * that read it — a fee rate the assessor quotes, a school identity the DepEd
 * exporters print — and that an unconfigured system behaves exactly as it did.
 */
class AdminPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Both caches hold a static memo for the life of the process, which is
        // exactly right in a request and wrong between tests — a notification
        // switched off in one would otherwise still be off in the next.
        SchoolGovernance::forget();
        SchoolCalendar::forget();
    }

    private function admin(): User
    {
        return User::firstOrCreate(
            ['email' => 'admin@mmsc.edu.ph'],
            ['name' => 'Alexis Ramos', 'password' => 'password', 'role' => 'admin', 'staff_title' => 'Administrator', 'status' => 'Active'],
        );
    }

    private function learner(array $attributes = []): Student
    {
        static $n = 0;
        $n++;

        return Student::create(array_merge([
            'student_no' => '2026-'.str_pad((string) $n, 5, '0', STR_PAD_LEFT),
            'first_name' => 'Juan'.$n, 'last_name' => 'Cruz', 'gender' => 'Male',
            'academic_year' => config('mmsc.academic_year'), 'grade_level' => 'Grade 7',
            'enrollment_status' => Student::OFFICIALLY_ENROLLED, 'student_status' => Student::ACTIVE,
        ], $attributes));
    }

    /* ---------------- role gating ---------------- */

    public function test_only_an_admin_can_reach_the_portal(): void
    {
        $registrar = User::create([
            'name' => 'R', 'email' => 'r@mmsc.edu.ph', 'password' => 'password',
            'role' => 'registrar', 'status' => 'Active',
        ]);

        $this->actingAs($registrar)->get('/admin')->assertStatus(403);
        $this->actingAs($registrar)->getJson('/admin/sync/accounts')->assertStatus(403);
        $this->actingAs($registrar)->patchJson('/admin/configuration/fees', [])->assertStatus(403);
    }

    /* ================= THE BOUNDARY =================
     |
     | Admin governs; the departments operate. Each of these is a thing the
     | earlier Admin mockup offered and this portal deliberately does not.
     */

    /**
     * The single broadest guard: no route under `admin.` performs an operation
     * a department owns.
     */
    public function test_no_admin_route_performs_a_department_operation(): void
    {
        $names = collect(Route::getRoutes())
            ->map(fn ($r) => (string) $r->getName())
            ->filter(fn (string $n) => str_starts_with($n, 'admin.'))
            ->values();

        $this->assertNotEmpty($names);

        /*
         * Named in full rather than matched as substrings. `grade` as a
         * substring is a false positive — `configuration.grade-levels` is the
         * academic *structure* Admin legitimately owns, not a learner's marks.
         * A guard that cries wolf on a correct route gets deleted the first
         * time it does, so it names the operations exactly.
         */
        $forbidden = [
            'grades', 'promotion', 'rollover', 'enrol', 'enroll', 'clearance',
            'refund', 'receipt', 'collection', 'assessment', 'payment', 'sections',
        ];

        foreach ($names as $name) {
            $segments = explode('.', $name);

            foreach ($forbidden as $operation) {
                $this->assertNotContains(
                    $operation,
                    $segments,
                    "Admin governs the system — {$name} looks like a department's own work.",
                );
            }
        }
    }

    /**
     * A family account follows a learner record. Creating one here would make a
     * login attached to no learner — a person no register, roster or clearance
     * matrix knows about.
     */
    public function test_admin_cannot_create_a_student_or_parent_account(): void
    {
        foreach (['student', 'parent'] as $role) {
            $this->actingAs($this->admin())
                ->postJson('/admin/accounts', [
                    'name' => 'New Person', 'email' => $role.'@example.com',
                    'role' => $role, 'staff_title' => 'Student',
                ])
                ->assertStatus(422)
                ->assertJsonValidationErrors('role');
        }

        $this->assertSame(0, User::whereIn('role', ['student', 'parent'])->count());
    }

    /**
     * An administrator who could quietly widen their own access until they
     * could edit a mark would make every other boundary advisory.
     */
    public function test_admin_cannot_grant_itself_academic_reach(): void
    {
        foreach (['grades', 'promotion', 'eosy_rollover'] as $capability) {
            /*
             * A 422 naming who can, rather than a 404. There is nothing to
             * conceal — an Administrator can see the Administrator column, it
             * is simply read-only for them. The silent 404 is reserved for a
             * role they cannot see at all.
             */
            $this->actingAs($this->admin())
                ->patchJson('/admin/permissions', [
                    'changes' => [['role' => 'admin', 'capability_key' => $capability, 'level' => 'full']],
                ])
                ->assertStatus(422)
                ->assertJsonValidationErrors('changes');

            $this->assertSame(
                'none',
                RolePermission::where('role', 'admin')->where('capability_key', $capability)->value('level'),
            );
        }
    }

    /**
     * And the Super Administrator, who *can* re-permission an Administrator,
     * still cannot hand them academic reach. This is a rule about the work, not
     * about who is asking: a mark is an academic judgement, and a correction
     * goes from the Adviser to the Registrar.
     */
    public function test_not_even_a_super_administrator_can_give_admin_academic_reach(): void
    {
        $super = User::create([
            'name' => 'Sys Admin', 'email' => 'super@mmsc.edu.ph', 'password' => 'password',
            'role' => 'super_admin', 'staff_title' => 'Super Administrator', 'status' => 'Active',
        ]);

        $this->actingAs($super)
            ->patchJson('/admin/permissions', [
                'changes' => [['role' => 'admin', 'capability_key' => 'grades', 'level' => 'full']],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('changes');

        $this->assertSame('none', RolePermission::where('role', 'admin')->where('capability_key', 'grades')->value('level'));
    }

    /** The seeded matrix has to encode the separation, not just permit it. */
    public function test_the_default_matrix_keeps_academic_work_away_from_admin(): void
    {
        foreach (['grades', 'promotion', 'eosy_rollover'] as $capability) {
            $this->assertSame(
                'none',
                RolePermission::where('role', 'admin')->where('capability_key', $capability)->value('level'),
                "Admin must not hold {$capability} by default",
            );
        }

        // And the offices that do own that work, do.
        $this->assertSame('own', RolePermission::where('role', 'adviser')->where('capability_key', 'grades')->value('level'));
        $this->assertSame('full', RolePermission::where('role', 'registrar')->where('capability_key', 'eosy_rollover')->value('level'));
    }

    /**
     * The matrix used to be keyed by display labels from a staffing model the
     * application no longer had — `Cashier`, `Teacher`, `Principal`. Every row
     * now names a role the `role` middleware actually gates on.
     */
    public function test_every_permission_row_names_a_real_portal_role(): void
    {
        $portalRoles = collect(config('mmsc.roles'))->keys()->all();

        foreach (RolePermission::query()->distinct()->pluck('role') as $role) {
            $this->assertContains($role, $portalRoles, "'{$role}' is not a role this system has");
        }
    }

    /** Admin sets the ceiling; the Registrar creates sections and places children. */
    public function test_admin_has_no_endpoint_that_touches_a_section(): void
    {
        $adminRoutes = collect(Route::getRoutes())
            ->filter(fn ($r) => str_starts_with((string) $r->getName(), 'admin.'))
            ->map(fn ($r) => (string) $r->uri())
            ->values();

        foreach ($adminRoutes as $uri) {
            $this->assertStringNotContainsString('section', $uri);
        }
    }

    /* ---------------- 1. accounts ---------------- */

    public function test_a_staff_account_is_created_pending_activation_with_a_temporary_password(): void
    {
        $response = $this->actingAs($this->admin())
            ->postJson('/admin/accounts', [
                'name' => 'Paolo Bautista', 'email' => 'paolo@mmsc.edu.ph',
                'role' => 'library', 'staff_title' => 'Librarian', 'department' => 'Learning Resource Centre',
            ])
            ->assertOk();

        $user = User::where('email', 'paolo@mmsc.edu.ph')->first();

        $this->assertSame('Pending Activation', $user->status);
        $this->assertTrue((bool) $user->must_change_password, 'a credential that travels in an inbox is not a password');
        $this->assertNotEmpty($response->json('temporary_password'));
    }

    public function test_admin_can_activate_pending_staff_account_and_staff_must_set_a_password_on_first_login(): void
    {
        $staff = User::create([
            'name' => 'Paolo Bautista',
            'email' => 'paolo@mmsc.edu.ph',
            'password' => bcrypt('MMSC-Abc234'),
            'role' => 'library',
            'staff_title' => 'Librarian',
            'status' => 'Pending Activation',
            'must_change_password' => true,
        ]);

        $this->actingAs($this->admin())
            ->get('/admin')
            ->assertOk()
            ->assertSee('Activate');

        $this->actingAs($this->admin())
            ->patchJson("/admin/accounts/{$staff->id}/status", ['status' => 'Active'])
            ->assertOk();

        $this->assertSame('Active', $staff->fresh()->status);

        $this->actingAs($staff->fresh())
            ->get('/library')
            ->assertRedirect(route('password.change'));
    }

    public function test_an_administrator_cannot_lock_themselves_out(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->patchJson("/admin/accounts/{$admin->id}/status", ['status' => 'Suspended'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');

        $this->assertSame('Active', $admin->fresh()->status);
    }

    public function test_status_changes_are_audited(): void
    {
        $user = User::create([
            'name' => 'Ronel Aquino', 'email' => 'ronel@mmsc.edu.ph', 'password' => 'password',
            'role' => 'library', 'staff_title' => 'Librarian', 'status' => 'Active',
        ]);

        $this->actingAs($this->admin())
            ->patchJson("/admin/accounts/{$user->id}/status", ['status' => 'Suspended'])
            ->assertOk();

        $entry = AuditLog::where('kind', 'account')->latest('id')->first();

        $this->assertStringContainsString('suspended', $entry->action);
        $this->assertSame('warning', $entry->severity);
    }

    /**
     * The invitation path replaces the mockup's "New Student Account" button:
     * the account already exists, and what failed is that nobody accepted it.
     * A *new* credential is issued because the previous one must not be
     * reusable.
     */
    public function test_re_inviting_issues_a_fresh_credential(): void
    {
        $user = User::create([
            'name' => 'Learner Account', 'email' => 'learner@mmsc.edu.ph', 'password' => 'password',
            'role' => 'student', 'staff_title' => 'Student', 'status' => 'Pending Activation',
        ]);

        $before = $user->password;

        $response = $this->actingAs($this->admin())
            ->postJson("/admin/accounts/{$user->id}/invite")
            ->assertOk();

        $this->assertNotEmpty($response->json('temporary_password'));
        $this->assertNotSame($before, $user->fresh()->password);
        $this->assertTrue((bool) $user->fresh()->must_change_password);
    }

    public function test_a_suspended_account_is_restored_before_it_can_be_invited_back(): void
    {
        $user = User::create([
            'name' => 'Gone', 'email' => 'gone@mmsc.edu.ph', 'password' => 'password',
            'role' => 'student', 'staff_title' => 'Student', 'status' => 'Suspended',
        ]);

        $this->actingAs($this->admin())
            ->postJson("/admin/accounts/{$user->id}/invite")
            ->assertStatus(422)
            ->assertJsonValidationErrors('invitation');
    }

    public function test_an_administrator_password_reset_sends_its_own_email_not_an_activation_notice(): void
    {
        Mail::fake();

        $user = User::create([
            'name' => 'John Juan Cruz', 'email' => 'john@mmsc.edu.ph', 'password' => 'old-password',
            'role' => 'registrar', 'staff_title' => 'Registrar', 'status' => 'Active',
        ]);

        $response = $this->actingAs($this->admin())
            ->postJson("/admin/accounts/{$user->id}/reset-password")
            ->assertOk()
            ->assertJsonPath('delivered', true);

        $this->assertNotEmpty($response->json('temporary_password'));
        Mail::assertSent(AdminPasswordReset::class, function (AdminPasswordReset $mail) use ($user, $response): bool {
            return $mail->hasTo($user->email)
                && $mail->envelope()->from?->address === 'mmsc.isdev@gmail.com'
                && $mail->userName === $user->name
                && $mail->temporaryPassword === $response->json('temporary_password')
                && $mail->resetBy === 'Alexis Ramos';
        });
        Mail::assertSent(AdminSystemNotification::class, fn (AdminSystemNotification $mail): bool => $mail->hasTo('mmsc.isdev@gmail.com')
            && $mail->subjectLine === 'Account password reset'
            && $mail->envelope()->from?->address === 'mmsc.isdev@gmail.com'
            && ! str_contains(serialize($mail->details), (string) $response->json('temporary_password')));
        Mail::assertNotSent(AdmissionNotice::class);
    }

    public function test_accounts_are_split_into_staff_and_family(): void
    {
        User::create(['name' => 'Staffer', 'email' => 's@mmsc.edu.ph', 'password' => 'x', 'role' => 'registrar', 'staff_title' => 'Registrar', 'status' => 'Active']);
        User::create(['name' => 'A Parent', 'email' => 'p@gmail.com', 'password' => 'x', 'role' => 'parent', 'staff_title' => 'Parent', 'status' => 'Active']);

        $payload = $this->actingAs($this->admin())->getJson('/admin/sync/accounts')->assertOk()->json();

        $this->assertContains('Staffer', array_column($payload['staff'], 'name'));
        $this->assertContains('A Parent', array_column($payload['family'], 'name'));
        $this->assertNotContains('A Parent', array_column($payload['staff'], 'name'));

        // The create form never offers a family role.
        $this->assertEmpty(array_intersect(['student', 'parent'], array_column($payload['staff_roles'], 'key')));
    }

    /* ---------------- 2. school configuration ---------------- */

    public function test_with_nothing_configured_the_school_identity_falls_back_to_config(): void
    {
        $this->assertSame(0, SchoolProfile::count());
        $this->assertSame((string) config('mmsc.school.name'), SchoolGovernance::school('name'));
    }

    /** The identity the DepEd exporters print, editable without a deploy. */
    public function test_the_school_profile_reaches_the_deped_exporters(): void
    {
        $this->actingAs($this->admin())
            ->patchJson('/admin/configuration/profile', [
                'name' => 'My Messiah School of Cavite',
                'deped_school_id' => '408921',
                'region' => 'Region IV-A',
                'division' => 'Cavite Province',
            ])
            ->assertOk();

        SchoolGovernance::forget();

        $this->assertSame('408921', SchoolGovernance::school('deped_school_id'));
        $this->assertSame('Region IV-A', SchoolGovernance::school('region'), 'SF5 asks for the region and it was previously env-only');
    }

    public function test_a_school_profile_change_is_audited_at_warning_level(): void
    {
        $this->actingAs($this->admin())
            ->patchJson('/admin/configuration/profile', ['division' => 'Cavite Province'])
            ->assertOk();

        $entry = AuditLog::where('kind', 'settings')->latest('id')->first();

        $this->assertStringContainsString('division', $entry->action);
        $this->assertSame('warning', $entry->severity, 'this prints on forms the school submits');
    }

    /**
     * Settings must not contradict the register: a grade the school says it
     * does not run, with children enrolled in it, is a state no screen could
     * explain.
     */
    public function test_a_grade_with_learners_cannot_be_switched_off(): void
    {
        $this->learner(['grade_level' => 'Grade 7']);

        $this->actingAs($this->admin())
            ->patchJson('/admin/configuration/grade-levels', ['grade_level' => 'Grade 7', 'is_offered' => false])
            ->assertStatus(422)
            ->assertJsonValidationErrors('is_offered');
    }

    public function test_a_section_ceiling_below_the_finalize_floor_is_refused(): void
    {
        $floor = (int) config('mmsc.sectioning.min_students', 20);

        $this->actingAs($this->admin())
            ->patchJson('/admin/configuration/grade-levels', [
                'grade_level' => 'Grade 4', 'is_offered' => true, 'max_section_size' => $floor - 1,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('max_section_size');
    }

    public function test_a_grade_ceiling_is_saved_and_readable(): void
    {
        $this->actingAs($this->admin())
            ->patchJson('/admin/configuration/grade-levels', [
                'grade_level' => 'Grade 4', 'is_offered' => true, 'max_section_size' => 38,
            ])
            ->assertOk();

        SchoolGovernance::forget();

        $this->assertSame(38, SchoolGovernance::maxSectionSize('Grade 4'));
        $this->assertNull(SchoolGovernance::maxSectionSize('Grade 5'), 'an unconfigured grade uses the system bound');
    }

    public function test_an_unoffered_grade_drops_out_of_the_offered_list(): void
    {
        GradeLevelSetting::create(['grade_level' => 'Grade 12', 'band' => 'shs', 'is_offered' => false]);
        SchoolGovernance::forget();

        $this->assertNotContains('Grade 12', SchoolGovernance::offeredGrades());
        $this->assertContains('Grade 11', SchoolGovernance::offeredGrades());
    }

    public function test_with_no_grades_configured_the_school_offers_grade_1_to_12(): void
    {
        $this->assertSame(GradeLevelSetting::allGrades(), SchoolGovernance::offeredGrades());
        $this->assertNotContains('Kinder', SchoolGovernance::offeredGrades());
    }

    /** The section board is the Registrar's; Admin only counts it. */
    public function test_the_configuration_screen_reports_sections_read_only(): void
    {
        Section::create([
            'academic_year' => config('mmsc.academic_year'), 'grade_level' => 'Grade 7',
            'name' => 'St. Agnes', 'capacity' => 40, 'min_students' => 1,
        ]);

        $grades = collect(AdminPortalPresenter::configuration()['grades']);
        $grade7 = $grades->firstWhere('grade_level', 'Grade 7');

        $this->assertSame(1, $grade7['sections']);
    }

    /* ---------------- 3. fee configuration ---------------- */

    public function test_with_no_rate_configured_the_assessor_uses_the_config_table(): void
    {
        $this->assertSame(0, FeeSetting::count());
        $this->assertSame(
            (int) config('mmsc.fees.tuition.Grade 7'),
            StudentAssessor::tuitionFor('Grade 7'),
        );
    }

    /** Admin sets the rate; Accounting quotes it. */
    public function test_a_configured_rate_is_what_the_assessor_quotes(): void
    {
        $this->actingAs($this->admin())
            ->patchJson('/admin/configuration/fees', [
                'category' => 'tuition', 'scope_key' => 'Grade 7', 'amount' => 33500,
            ])
            ->assertOk();

        SchoolGovernance::forget();

        $this->assertSame(33500, StudentAssessor::tuitionFor('Grade 7'));
        $this->assertSame(
            (int) config('mmsc.fees.tuition.Grade 8'),
            StudentAssessor::tuitionFor('Grade 8'),
            'an unconfigured grade still falls back',
        );
    }

    /**
     * "The school has not set a rate" and "the rate is zero" are different
     * facts, and the assessors already distinguish them.
     */
    public function test_clearing_a_rate_removes_it_rather_than_storing_zero(): void
    {
        FeeSetting::create([
            'academic_year' => config('mmsc.academic_year'),
            'category' => 'tuition', 'scope_key' => 'Grade 7', 'amount' => 33500,
        ]);

        $this->actingAs($this->admin())
            ->patchJson('/admin/configuration/fees', [
                'category' => 'tuition', 'scope_key' => 'Grade 7', 'amount' => null,
            ])
            ->assertOk();

        $this->assertSame(0, FeeSetting::count());

        SchoolGovernance::forget();
        $this->assertSame((int) config('mmsc.fees.tuition.Grade 7'), StudentAssessor::tuitionFor('Grade 7'));
    }

    public function test_a_rate_change_is_audited_at_warning_level(): void
    {
        $this->actingAs($this->admin())
            ->patchJson('/admin/configuration/fees', ['category' => 'tuition', 'scope_key' => 'Grade 7', 'amount' => 33500])
            ->assertOk();

        $entry = AuditLog::where('kind', 'settings')->latest('id')->first();

        $this->assertStringContainsString('33,500', $entry->action);
        $this->assertSame('warning', $entry->severity);
    }

    /** Configuring a rate must not create an assessment, a payment or a charge. */
    public function test_setting_a_rate_bills_nobody(): void
    {
        $this->learner();

        $this->actingAs($this->admin())
            ->patchJson('/admin/configuration/fees', ['category' => 'tuition', 'scope_key' => 'Grade 7', 'amount' => 33500])
            ->assertOk();

        $this->assertSame(0, StudentAssessment::count());
        $this->assertSame(0, StudentPayment::count());
        $this->assertSame(0, AccountingCharge::count());
    }

    /* ---------------- 4. security and audit ---------------- */

    /**
     * The mockup's attention panel was five hardcoded lines. Every item is now
     * derived from real account state, and an empty list is a real answer.
     */
    public function test_security_items_are_derived_from_real_account_state(): void
    {
        $this->admin()->update(['two_factor_confirmed_at' => now(), 'last_login_at' => now()]);

        $this->assertEmpty(AdminPortalPresenter::security()['items'], 'a clean system has nothing to report');

        User::create([
            'name' => 'Locked Out', 'email' => 'locked@mmsc.edu.ph', 'password' => 'x',
            'role' => 'library', 'staff_title' => 'Librarian', 'status' => 'Locked',
        ]);

        $items = AdminPortalPresenter::security()['items'];

        $this->assertNotEmpty($items);
        $this->assertStringContainsString('locked', strtolower($items[0]['title']));
    }

    public function test_a_sensitive_role_without_two_factor_is_reported(): void
    {
        $this->admin()->update(['two_factor_confirmed_at' => null]);

        $counts = AdminPortalPresenter::security()['counts'];

        $this->assertGreaterThanOrEqual(1, $counts['no_mfa']);
    }

    public function test_the_audit_log_can_be_filtered_and_searched(): void
    {
        AuditLog::record('Account suspended', 'Ronel Aquino', 'account', 'warning');
        AuditLog::record('Permission changed', 'Roles', 'permission', 'warning');

        $accountOnly = $this->actingAs($this->admin())
            ->getJson('/admin/sync/audit?kind=account')->assertOk()->json('rows');

        $this->assertNotEmpty($accountOnly);
        $this->assertSame(['account'], collect($accountOnly)->pluck('kind')->unique()->values()->all());

        $searched = $this->actingAs($this->admin())
            ->getJson('/admin/sync/audit?q=ronel')->assertOk()->json('rows');

        $this->assertNotEmpty($searched);
        $this->assertStringContainsString('Ronel', $searched[0]['subject']);
    }

    /* ---------------- 5. system health ---------------- */

    /**
     * A health page that cannot go red is worse than none, because it is
     * trusted. Each check does the smallest real thing that proves the
     * dependency.
     */
    public function test_health_checks_are_run_rather_than_asserted(): void
    {
        $snapshot = SystemHealth::snapshot();

        $labels = collect($snapshot['checks'])->pluck('label');

        $this->assertContains('Database', $labels);
        $this->assertContains('Document storage', $labels);
        $this->assertContains('Email delivery', $labels);
        $this->assertContains('Backup', $labels);

        $this->assertSame(SystemHealth::OK, collect($snapshot['checks'])->firstWhere('label', 'Database')['state']);
    }

    /** A green "backed up" on a school with no backup is the worst line here. */
    public function test_an_unconfigured_backup_reads_unknown_rather_than_healthy(): void
    {
        config(['mmsc.system.backup_marker' => storage_path('app/definitely-not-here.txt')]);

        $backup = collect(SystemHealth::snapshot()['checks'])->firstWhere('label', 'Backup');

        $this->assertSame(SystemHealth::UNKNOWN, $backup['state']);
        $this->assertStringContainsString('Nothing here can confirm', $backup['detail']);
    }

    /** The test suite runs on the array mailer, which delivers nothing. */
    public function test_a_mailer_that_does_not_deliver_is_not_reported_as_healthy(): void
    {
        config(['mail.default' => 'log']);

        $mail = collect(SystemHealth::snapshot()['checks'])->firstWhere('label', 'Email delivery');

        $this->assertSame(SystemHealth::WARN, $mail['state']);
    }

    /* ---------------- the page itself ---------------- */

    public function test_the_page_seeds_only_the_dashboard(): void
    {
        $page = $this->actingAs($this->admin())->get('/admin')->assertOk();

        $this->assertNotEmpty($page->viewData('dashboardRaw')['stats']);

        foreach (['accountsRaw' => 'staff', 'permissionsRaw' => 'rows', 'auditRaw' => 'rows'] as $key => $inner) {
            $this->assertSame([], $page->viewData($key)[$inner], "{$key} must not be seeded");
        }

        foreach (['accounts', 'permissions', 'configuration', 'audit', 'security', 'health'] as $endpoint) {
            $this->actingAs($this->admin())->getJson("/admin/sync/{$endpoint}")->assertOk();
        }
    }

    public function test_the_staff_account_form_offers_school_offices_and_custom_department(): void
    {
        $page = $this->actingAs($this->admin())->get('/admin')->assertOk();

        $page->assertSee('<select x-model="newForm.department"', false)
            ->assertSee("Registrar's Office", false)
            ->assertSee('Accounting / Finance')
            ->assertSee('Guidance Office')
            ->assertSee('Library / Learning Resource Center')
            ->assertSee("School Head / Principal's Office", false)
            ->assertSee("x-show=\"newForm.department === 'Other'\"", false)
            ->assertSee('Enter office or department');
    }

    public function test_the_dashboard_carries_system_state_and_not_a_department_ledger(): void
    {
        $labels = collect(AdminPortalPresenter::dashboard()['stats'])->pluck('label')->implode(' | ');

        foreach (['Collected', 'Receivable', 'Revenue', 'Outstanding balance', 'Promotion'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $labels);
        }

        $this->assertStringContainsString('Active user accounts', $labels);

        // Access Requests was removed: nothing in the application ever created
        // one, so the queue could only ever show seeded rows.
        $this->assertStringNotContainsString('access request', strtolower($labels));
    }

    /* ================= THE SUPER ADMINISTRATOR HIERARCHY =================
     |
     | An Administrator who could suspend the Super Administrator, or grant
     | itself the Super Administrator's permissions, would make the hierarchy
     | decorative. Refusals on things an Administrator cannot even SEE are 404
     | rather than 403 on purpose: a "you may not touch that" confirms the
     | account exists and names a target worth attacking.
     */

    private function superAdmin(): User
    {
        return User::firstOrCreate(
            ['email' => 'superadmin@mmsc.edu.ph'],
            ['name' => 'Sys Admin', 'password' => 'password', 'role' => 'super_admin', 'staff_title' => 'Super Administrator', 'status' => 'Active'],
        );
    }

    public function test_an_administrator_never_receives_the_super_administrator_account(): void
    {
        $super = $this->superAdmin();

        $seen = $this->actingAs($this->admin())
            ->getJson('/admin/sync/accounts')->assertOk()->json();

        $this->assertNotContains($super->email, array_column($seen['staff'], 'email'));
        $this->assertNotContains($super->email, array_column($seen['family'], 'email'));

        // The Super Administrator does see it, which is what makes this a scope
        // rather than a bug.
        $superSees = $this->actingAs($super)->getJson('/admin/sync/accounts')->assertOk()->json();
        $this->assertContains($super->email, array_column($superSees['staff'], 'email'));
    }

    public function test_an_administrator_cannot_act_on_the_super_administrator(): void
    {
        $super = $this->superAdmin();
        $admin = $this->admin();

        $this->actingAs($admin)->patchJson("/admin/accounts/{$super->id}/status", ['status' => 'Suspended'])->assertStatus(404);
        $this->actingAs($admin)->postJson("/admin/accounts/{$super->id}/reset-password")->assertStatus(404);
        $this->actingAs($admin)->postJson("/admin/accounts/{$super->id}/invite")->assertStatus(404);

        $this->assertSame('Active', $super->fresh()->status);
    }

    public function test_an_administrator_never_receives_the_super_administrator_permission_column(): void
    {
        $columns = fn (User $viewer) => collect(
            $this->actingAs($viewer)->getJson('/admin/sync/permissions')->assertOk()->json('roles')
        )->pluck('key')->all();

        $this->assertNotContains('super_admin', $columns($this->admin()));
        $this->assertContains('super_admin', $columns($this->superAdmin()));
    }

    public function test_an_administrator_cannot_change_super_administrator_permissions(): void
    {
        $this->superAdmin();

        $before = RolePermission::where('role', 'super_admin')->where('capability_key', 'user_accounts')->value('level');

        $this->actingAs($this->admin())
            ->patchJson('/admin/permissions', [
                'changes' => [['role' => 'super_admin', 'capability_key' => 'user_accounts', 'level' => 'none']],
            ])
            ->assertStatus(404);

        $this->assertSame(
            $before,
            RolePermission::where('role', 'super_admin')->where('capability_key', 'user_accounts')->value('level'),
        );
    }

    /**
     * An Administrator sees the Administrator column — omitting it would make
     * the matrix lie about what the system enforces — but it is read-only for
     * them.
     */
    public function test_the_administrator_column_is_visible_but_read_only_to_an_administrator(): void
    {
        $roles = collect($this->actingAs($this->admin())->getJson('/admin/sync/permissions')->assertOk()->json('roles'))
            ->keyBy('key');

        $this->assertTrue($roles->has('admin'));
        $this->assertFalse($roles['admin']['editable']);
        $this->assertTrue($roles['registrar']['editable'], 'the operational roles stay editable');
    }

    public function test_only_a_super_administrator_creates_an_administrator(): void
    {
        $this->actingAs($this->admin())
            ->postJson('/admin/accounts', [
                'name' => 'Second Admin', 'email' => 'admin2@mmsc.edu.ph',
                'role' => 'admin', 'staff_title' => 'Administrator',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('role');

        $this->actingAs($this->superAdmin())
            ->postJson('/admin/accounts', [
                'name' => 'Second Admin', 'email' => 'admin2@mmsc.edu.ph',
                'role' => 'admin', 'staff_title' => 'Administrator',
            ])
            ->assertOk();

        $this->assertSame('admin', User::where('email', 'admin2@mmsc.edu.ph')->value('role'));
    }

    /**
     * The highest privilege in the system is never one more option in a
     * dropdown — that is how it gets handed out by accident, by somebody
     * picking the wrong line while creating a librarian.
     */
    public function test_super_administrator_is_not_a_choice_in_the_staff_create_form(): void
    {
        foreach ([$this->admin(), $this->superAdmin()] as $viewer) {
            $roles = collect($this->actingAs($viewer)->getJson('/admin/sync/accounts')->assertOk()->json('staff_roles'))
                ->pluck('key');

            $this->assertNotContains('super_admin', $roles, 'not even for a Super Administrator');
        }
    }

    public function test_the_super_administrator_creation_endpoint_is_hidden_from_an_administrator(): void
    {
        $this->actingAs($this->admin())
            ->postJson('/admin/accounts/super', [
                'name' => 'Sneaky', 'email' => 'sneaky@mmsc.edu.ph',
                'reason' => 'I would like full control of the system please', 'acknowledged' => true,
            ])
            ->assertStatus(404);

        $this->assertSame(0, User::where('email', 'sneaky@mmsc.edu.ph')->count());
    }

    public function test_creating_a_super_administrator_demands_a_reason_and_an_acknowledgement(): void
    {
        $super = $this->superAdmin();

        $this->actingAs($super)
            ->postJson('/admin/accounts/super', [
                'name' => 'Second Super', 'email' => 'super2@mmsc.edu.ph',
                'reason' => 'ok', 'acknowledged' => true,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('reason');

        $this->actingAs($super)
            ->postJson('/admin/accounts/super', [
                'name' => 'Second Super', 'email' => 'super2@mmsc.edu.ph',
                'reason' => 'Second custodian for business continuity', 'acknowledged' => false,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('acknowledged');
    }

    public function test_creating_a_super_administrator_is_audited_with_its_reason(): void
    {
        $this->actingAs($this->superAdmin())
            ->postJson('/admin/accounts/super', [
                'name' => 'Second Super', 'email' => 'super2@mmsc.edu.ph',
                'reason' => 'Second custodian for business continuity',
                'acknowledged' => true,
            ])
            ->assertOk();

        $entry = AuditLog::where('kind', 'account')->latest('id')->first();

        $this->assertStringContainsString('SUPER ADMINISTRATOR', $entry->action);
        $this->assertStringContainsString('business continuity', $entry->action);
        $this->assertSame('warning', $entry->severity);
    }

    /**
     * Concealment here is about *management*, not about history. An audit trail
     * that hides an actor defeats the one record that exists to be read
     * afterwards, and accountability that only runs downwards is not
     * accountability.
     */
    public function test_the_audit_trail_is_not_filtered_by_hierarchy(): void
    {
        $super = $this->superAdmin();

        $this->actingAs($super)
            ->patchJson('/admin/permissions', [
                'changes' => [['role' => 'registrar', 'capability_key' => 'audit_logs', 'level' => 'full']],
            ])
            ->assertOk();

        $rows = $this->actingAs($this->admin())->getJson('/admin/sync/audit')->assertOk()->json('rows');

        $this->assertNotEmpty(
            collect($rows)->firstWhere('who', $super->name),
            'an Administrator still sees what the Super Administrator did',
        );
    }

    /* ================= THE ACTIVATION EMAIL ================= */

    /**
     * A new staff member is emailed their credentials.
     *
     * A staff account has no learner behind it, so this addresses the person
     * directly rather than a guardian — which is why it is its own notifier
     * method and not the family one.
     */
    public function test_creating_a_staff_account_emails_the_activation_details(): void
    {
        Mail::fake();

        $this->actingAs($this->admin())
            ->postJson('/admin/accounts', [
                'name' => 'Paolo Bautista', 'email' => 'paolo@mmsc.edu.ph',
                'role' => 'library', 'staff_title' => 'Librarian', 'department' => 'Learning Resource Centre',
            ])
            ->assertOk()
            ->assertJson(['delivered' => true]);

        Mail::assertSent(AdmissionNotice::class, function (AdmissionNotice $mail) {
            return $mail->hasTo('paolo@mmsc.edu.ph')
                && str_contains($mail->subjectLine, 'staff account')
                && array_key_exists('Temporary password', $mail->details)
                && $mail->details['Username'] === 'paolo@mmsc.edu.ph';
        });
    }

    public function test_a_new_super_administrator_is_emailed_too(): void
    {
        Mail::fake();

        $this->actingAs($this->superAdmin())
            ->postJson('/admin/accounts/super', [
                'name' => 'Second Super', 'email' => 'super2@mmsc.edu.ph',
                'reason' => 'Second custodian for business continuity', 'acknowledged' => true,
            ])
            ->assertOk()
            ->assertJson(['delivered' => true]);

        Mail::assertSent(AdmissionNotice::class, fn (AdmissionNotice $m) => $m->hasTo('super2@mmsc.edu.ph'));
    }

    /**
     * The account is already in the database by the time the mail is attempted,
     * so an unreachable host must not roll that back. It reports the failure
     * and the administrator hands the credential over instead.
     */
    public function test_an_undeliverable_email_still_creates_the_account(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP host unreachable'));

        $response = $this->actingAs($this->admin())
            ->postJson('/admin/accounts', [
                'name' => 'Paolo Bautista', 'email' => 'paolo@mmsc.edu.ph',
                'role' => 'library', 'staff_title' => 'Librarian',
            ])
            ->assertOk();

        $this->assertSame(1, User::where('email', 'paolo@mmsc.edu.ph')->count());
        $this->assertFalse($response->json('delivered'));
        $this->assertNotEmpty($response->json('temporary_password'), 'the credential is still handed to the administrator');
        $this->assertStringContainsString('could not be sent', $response->json('message'));
    }

    /** Whether the email went is on the record, not only on the screen. */
    public function test_the_audit_entry_says_whether_the_email_was_sent(): void
    {
        Mail::fake();

        $this->actingAs($this->admin())
            ->postJson('/admin/accounts', [
                'name' => 'Paolo Bautista', 'email' => 'paolo@mmsc.edu.ph',
                'role' => 'library', 'staff_title' => 'Librarian',
            ])
            ->assertOk();

        $entry = AuditLog::where('kind', 'account')->latest('id')->first();

        $this->assertStringContainsString('activation email sent', $entry->action);
    }

    /**
     * The same switch that governs a family's invitation. An account created
     * with nobody told how to reach it is the failure mode either way, so the
     * school gets one control over both.
     */
    public function test_the_invitation_switch_stops_the_staff_email_too(): void
    {
        Mail::fake();

        NotificationSetting::create(['setting_key' => 'account_invitation', 'enabled' => false]);
        SchoolCalendar::forget();

        $response = $this->actingAs($this->admin())
            ->postJson('/admin/accounts', [
                'name' => 'Paolo Bautista', 'email' => 'paolo@mmsc.edu.ph',
                'role' => 'library', 'staff_title' => 'Librarian',
            ])
            ->assertOk();

        Mail::assertNothingSent();

        // The account exists and the credential is still on screen, so nobody
        // is created with no way to reach them.
        $this->assertSame(1, User::where('email', 'paolo@mmsc.edu.ph')->count());
        $this->assertNotEmpty($response->json('temporary_password'));
    }

    /** Re-inviting a staff account emails them, exactly as a family one does. */
    public function test_re_inviting_a_staff_account_emails_them(): void
    {
        $user = User::create([
            'name' => 'Never Activated', 'email' => 'never@mmsc.edu.ph', 'password' => 'x',
            'role' => 'library', 'staff_title' => 'Librarian', 'status' => 'Pending Activation',
        ]);

        Mail::fake();

        $this->actingAs($this->admin())
            ->postJson("/admin/accounts/{$user->id}/invite")
            ->assertOk()
            ->assertJson(['delivered' => true]);

        Mail::assertSent(AdmissionNotice::class, fn (AdmissionNotice $m) => $m->hasTo('never@mmsc.edu.ph'));
    }

    /* ================= ADVISER TEACHING GRADES ================= */

    /**
     * Recorded so the Registrar's adviser picker can put the appropriate
     * teachers first. It sorts the list; it never restricts it.
     */
    public function test_a_teacher_can_be_recorded_against_the_grades_they_take(): void
    {
        $this->actingAs($this->admin())
            ->postJson('/admin/accounts', [
                'name' => 'Mark Sy', 'email' => 'mark@mmsc.edu.ph',
                'role' => 'adviser', 'staff_title' => 'Teacher',
                'teaching_grade_levels' => ['Grade 11', 'Grade 12'],
            ])
            ->assertOk();

        $teacher = User::where('email', 'mark@mmsc.edu.ph')->first();

        $this->assertSame(['Grade 11', 'Grade 12'], $teacher->teaching_grade_levels);
        $this->assertTrue($teacher->teachesGrade('Grade 11'));
        $this->assertFalse($teacher->teachesGrade('Grade 3'));
    }

    public function test_a_grade_that_the_school_does_not_run_is_refused(): void
    {
        $this->actingAs($this->admin())
            ->postJson('/admin/accounts', [
                'name' => 'Nobody', 'email' => 'nobody@mmsc.edu.ph',
                'role' => 'adviser', 'staff_title' => 'Teacher',
                'teaching_grade_levels' => ['Kinder'],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('teaching_grade_levels.0');
    }

    /**
     * The column was added after the staff were. A teacher with nothing
     * recorded stays eligible for every grade rather than dropping out of the
     * picker.
     */
    public function test_a_teacher_with_no_grades_recorded_is_eligible_for_all_of_them(): void
    {
        $teacher = User::create([
            'name' => 'Old Hand', 'email' => 'old@mmsc.edu.ph', 'password' => 'x',
            'role' => 'adviser', 'staff_title' => 'Teacher', 'status' => 'Active',
        ]);

        $this->assertTrue($teacher->teachesGrade('Grade 1'));
        $this->assertTrue($teacher->teachesGrade('Grade 12'));
        $this->assertNull($teacher->teachingGradesLabel());
    }

    /** Sectioning receives the grades, which is what its picker sorts by. */
    public function test_the_sectioning_adviser_list_carries_the_teaching_grades(): void
    {
        User::create([
            'name' => 'Mark Sy', 'email' => 'mark@mmsc.edu.ph', 'password' => 'x',
            'role' => 'adviser', 'staff_title' => 'Teacher', 'status' => 'Active',
            'teaching_grade_levels' => ['Grade 11', 'Grade 12'],
        ]);

        $advisers = collect(SectioningPresenter::payload(config('mmsc.academic_year'))['advisers']);
        $mark = $advisers->firstWhere('name', 'Mark Sy');

        $this->assertNotNull($mark);
        $this->assertSame(['Grade 11', 'Grade 12'], $mark['teaches']);
        $this->assertSame('Grade 11, Grade 12', $mark['teaches_label']);
    }

    /**
     * Access Requests was removed rather than left as a mockup: nothing in the
     * application ever created one, so the queue could only ever show rows a
     * seeder put there.
     */
    public function test_the_access_request_queue_is_gone_rather_than_showing_fixtures(): void
    {
        $names = collect(Route::getRoutes())->map(fn ($r) => (string) $r->getName());

        $this->assertEmpty(
            $names->filter(fn (string $n) => str_contains($n, 'access-request'))->all(),
            'a queue with no producer is a mockup with a table behind it',
        );

        $labels = collect(AdminPortalPresenter::dashboard()['stats'])->pluck('label')->implode(' | ');
        $this->assertStringNotContainsString('access request', strtolower($labels));
    }

    /** Capability rows must stay a grid a person can actually read. */
    public function test_the_permission_matrix_stays_small_enough_to_read(): void
    {
        $this->assertLessThanOrEqual(
            15,
            Capability::count(),
            'a matrix nobody can take in is a matrix nobody checks',
        );
    }
}
