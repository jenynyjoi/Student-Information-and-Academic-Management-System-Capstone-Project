<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureTwoFactorSatisfied;
use App\Models\AuditLog;
use App\Models\SecurityPolicySetting;
use App\Models\Student;
use App\Models\User;
use App\Providers\AppServiceProvider;
use App\Support\BackupCipher;
use App\Support\BackupService;
use App\Support\SecurityPolicy;
use App\Support\SuperAdminPresenter;
use App\Support\TwoFactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * The controls that stand between a stolen password and the school's records.
 *
 * Two of these tests matter more than the rest and are worth naming: that the
 * second factor is genuinely *enforced* rather than merely recorded — it was
 * reported-only for the whole life of the Super Admin portal, and the screen
 * said so — and that a truncated backup is refused rather than restored, which
 * is the one failure in this module that would look like success.
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        SecurityPolicy::forget();
        RateLimiter::clear('login:privileged@mmsc.edu.ph|127.0.0.1');
        RateLimiter::clear('login-source:127.0.0.1');
    }

    /* ================= helpers ================= */

    private function user(string $role, string $email, array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'name' => ucfirst($role).' User',
            'email' => $email,
            'role' => $role,
            'status' => 'Active',
            'password' => Hash::make('password'),
            'must_change_password' => false,
        ], $attributes));
    }

    private function enforceTwoFactor(bool $on = true): void
    {
        SecurityPolicySetting::truncate();

        SecurityPolicySetting::create([
            'require_2fa_for_privileged' => $on,
            'password_min_length' => 8,
            'password_requires_upper' => false,
            'password_requires_number' => false,
        ]);

        SecurityPolicy::forget();
    }

    /** A user already holding a confirmed second factor, plus its secret. */
    private function enrolled(string $role = 'registrar', string $email = 'privileged@mmsc.edu.ph'): array
    {
        $secret = TwoFactor::generateSecret();

        $user = $this->user($role, $email, [
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => ['AAAAA-BBBBB', 'CCCCC-DDDDD'],
        ]);

        return [$user, $secret];
    }

    private function currentCode(string $secret): string
    {
        return (new Google2FA)->getCurrentOtp($secret);
    }

    /** @return array<string, mixed> */
    private function policyPayload(bool $twoFactor): array
    {
        return [
            'require_2fa_for_privileged' => $twoFactor,
            'failed_login_threshold' => null,
            'session_timeout_minutes' => null,
            'password_min_length' => 8,
            'password_requires_upper' => false,
            'password_requires_number' => false,
        ];
    }

    /* ================================================================
     | Two-factor — the gap the system used to report about itself
     |================================================================ */

    public function test_the_policy_screen_no_longer_reports_two_factor_as_unenforced(): void
    {
        $row = collect(SuperAdminPresenter::securityPolicy()['enforcement'])
            ->firstWhere('key', 'require_2fa_for_privileged');

        // This assertion is the inverse of the one in SuperAdminPortalTest that
        // pinned `enforced => false` while there was nothing behind it. There
        // is something behind it now.
        $this->assertTrue($row['enforced']);
        $this->assertStringContainsString('Enforced at sign-in', $row['note']);
    }

    public function test_no_screen_still_says_the_second_factor_cannot_be_enforced(): void
    {
        /*
         * The Security Policy screen carried a banner reading "Three of these
         * enforce. One only reports", and the enforcement row said in as many
         * words that there was no second-factor challenge to enforce with. Both
         * were the honest thing to print while they were true.
         *
         * A screen still describing a control as doing nothing, once it does
         * something, is the same class of lie the honesty note existed to
         * prevent — so it is pinned in this direction too. This was caught by
         * eye in a browser after the presenter had already been updated.
         */
        $user = $this->user('super_admin', 'super@mmsc.edu.ph');

        $html = $this->actingAs($user)->get('/superadmin')->assertOk()->getContent();

        foreach ([
            'no second-factor challenge to enforce with',
            'Three of these enforce',
            'Reported, not enforced',
        ] as $staleClaim) {
            $this->assertStringNotContainsString($staleClaim, $html, "Stale claim still on screen: {$staleClaim}");
        }
    }

    /* ---------------- three tiers ---------------- */

    public function test_every_office_that_moves_a_record_or_takes_money_is_required(): void
    {
        $this->assertSame(
            ['super_admin', 'admin', 'registrar', 'accounting', 'school_head', 'guidance', 'adviser'],
            TwoFactor::requiredRoles(),
        );
    }

    public function test_the_counter_roles_may_enrol_and_are_never_compelled(): void
    {
        $this->enforceTwoFactor();

        // A lost phone at the lunch queue stops the queue, and neither office
        // holds records the required roles do not already hold.
        foreach (['canteen', 'library'] as $role) {
            $this->assertContains($role, TwoFactor::optionalRoles());
            $this->assertFalse(TwoFactor::required($this->user($role, "{$role}@mmsc.edu.ph")));
        }
    }

    public function test_a_family_account_can_never_be_compelled_even_if_the_required_list_says_so(): void
    {
        $this->enforceTwoFactor();

        /*
         * The rule is enforced in code rather than left to the config lists
         * being disjoint. Somebody widening the required list by hand must not
         * be able to lock a family out of their own child's record — a guardian
         * may share one phone between several children, may not own a
         * smartphone, and has no office to walk into at 9pm.
         */
        config(['mmsc.security.two_factor_roles.required' => [
            'super_admin', 'admin', 'registrar', 'accounting', 'school_head', 'guidance', 'adviser',
            'student', 'parent',
        ]]);

        foreach (['student', 'parent'] as $role) {
            $user = $this->user($role, "{$role}@mmsc.edu.ph");

            $this->assertFalse(TwoFactor::required($user), "{$role} must never be compelled");
            $this->assertNotContains($role, TwoFactor::requiredRoles());
        }
    }

    public function test_a_family_account_may_still_enrol_voluntarily(): void
    {
        $this->enforceTwoFactor();

        // Never mandatory is not the same as unavailable.
        $parent = $this->user('parent', 'guardian@gmail.com');

        $this->actingAs($parent)->get(route('two-factor.setup'))->assertOk()->assertSee('Set Up Two-Factor');
    }

    public function test_a_newly_required_office_is_confined_once_enforcement_is_on(): void
    {
        $this->enforceTwoFactor();

        // These three joined the required list after the first build, which had
        // only the four that hold accounts and money.
        foreach (['school_head' => '/school-head', 'guidance' => '/guidance', 'adviser' => '/adviser'] as $role => $url) {
            $this->actingAs($this->user($role, "{$role}@mmsc.edu.ph"))
                ->get($url)
                ->assertRedirect(route('two-factor.setup'));
        }
    }

    public function test_every_portal_offers_its_own_account_a_way_to_enrol(): void
    {
        /*
         * "Available but never mandatory" is only true if it is actually
         * reachable. Before the shared menu component, only two portals linked
         * to enrollment at all — everybody else would have had to know the URL,
         * which is not availability.
         */
        $portals = [
            'super_admin' => '/superadmin', 'admin' => '/admin', 'registrar' => '/registrar',
            'accounting' => '/accounting', 'school_head' => '/school-head', 'guidance' => '/guidance',
            'adviser' => '/adviser', 'canteen' => '/canteen', 'library' => '/library',
        ];

        foreach ($portals as $role => $url) {
            $html = $this->actingAs($this->user($role, "{$role}-menu@mmsc.edu.ph"))
                ->get($url)->assertOk()->getContent();

            $this->assertStringContainsString(
                route('two-factor.setup'),
                $html,
                "The {$role} portal offers no way to set up two-factor",
            );
        }
    }

    public function test_the_menu_never_tells_a_family_account_it_is_required(): void
    {
        $parent = $this->user('parent', 'guardian@gmail.com');
        Student::query()->delete();

        $html = $this->actingAs($parent)->get('/my-children')->getContent();

        // It is offered, not demanded.
        $this->assertStringNotContainsString('Required for your role', $html);
    }

    public function test_a_privileged_account_can_reach_enrollment_from_its_own_portal(): void
    {
        /*
         * The rollout asks the Super Administrator and Administrator to enrol
         * before enforcement is switched on — and until this, the Administrator
         * portal offered no way to do it. The one person the order depends on
         * would have had to know the URL.
         */
        $admin = $this->user('admin', 'admin@mmsc.edu.ph');

        $html = $this->actingAs($admin)->get('/admin')->assertOk()->getContent();

        $this->assertStringContainsString(route('two-factor.setup'), $html);
        $this->assertStringContainsString('Set up two-factor', $html);
    }

    public function test_an_already_enrolled_account_visiting_voluntarily_is_not_dead_ended(): void
    {
        // Enforcement off, so nothing is confining them — they simply clicked
        // "Two-factor" in their own menu. Bouncing them to a screen demanding a
        // code, with no way back except signing out, punishes them for checking.
        $this->enforceTwoFactor(false);
        [$admin] = $this->enrolled('admin', 'admin@mmsc.edu.ph');

        $this->actingAs($admin)
            ->get(route('two-factor.setup'))
            ->assertOk()
            ->assertSee('Two-Factor Is On')
            ->assertSee('Back to my portal');
    }

    public function test_an_account_the_gate_is_actually_holding_still_goes_to_the_challenge(): void
    {
        // The other way in. Here the challenge is exactly right, and it
        // deliberately has no way back.
        $this->enforceTwoFactor();
        [$admin] = $this->enrolled('admin', 'admin@mmsc.edu.ph');

        $this->actingAs($admin)
            ->get(route('two-factor.setup'))
            ->assertRedirect(route('two-factor.challenge'));
    }

    /* ---------------- the rollout, not just the switch ---------------- */

    public function test_enforcement_cannot_be_switched_on_before_the_owners_have_enrolled(): void
    {
        /*
         * THE FLIP IS THE DANGEROUS MOMENT, NOT THE SETTING. The Super
         * Administrator and Administrator are the only accounts that can turn
         * this back off — one locked out by a control nobody has walked through
         * has nobody left to ask.
         */
        $superAdmin = $this->user('super_admin', 'super@mmsc.edu.ph');
        $this->user('admin', 'admin@mmsc.edu.ph');

        $this->actingAs($superAdmin)
            ->patchJson('/superadmin/policy', $this->policyPayload(true))
            ->assertStatus(422)
            ->assertJsonValidationErrors('require_2fa_for_privileged');

        SecurityPolicy::forget();
        $this->assertFalse(SecurityPolicy::requiresTwoFactorForPrivileged());
    }

    public function test_switching_it_on_names_who_is_about_to_be_confined_and_asks_for_confirmation(): void
    {
        $superAdmin = $this->user('super_admin', 'super@mmsc.edu.ph', [
            'two_factor_secret' => TwoFactor::generateSecret(),
            'two_factor_confirmed_at' => now(),
        ]);
        $this->user('admin', 'admin@mmsc.edu.ph', [
            'two_factor_secret' => TwoFactor::generateSecret(),
            'two_factor_confirmed_at' => now(),
        ]);
        $this->user('accounting', 'cashier@mmsc.edu.ph', ['name' => 'Carlos Mendoza']);

        $response = $this->actingAs($superAdmin)
            ->patchJson('/superadmin/policy', $this->policyPayload(true))
            ->assertStatus(422);

        $message = $response->json('errors.require_2fa_for_privileged.0');

        // Named, not counted — "1 account affected" is not something anybody
        // can act on before pressing the button.
        $this->assertStringContainsString('Carlos Mendoza', $message);
        $this->assertStringContainsString('enrollment week', $message);
    }

    public function test_an_acknowledged_rollout_goes_through_and_is_recorded(): void
    {
        $superAdmin = $this->user('super_admin', 'super@mmsc.edu.ph', [
            'two_factor_secret' => TwoFactor::generateSecret(),
            'two_factor_confirmed_at' => now(),
        ]);
        $this->user('admin', 'admin@mmsc.edu.ph', [
            'two_factor_secret' => TwoFactor::generateSecret(),
            'two_factor_confirmed_at' => now(),
        ]);
        $this->user('accounting', 'cashier@mmsc.edu.ph');

        $this->actingAs($superAdmin)
            ->patchJson('/superadmin/policy', $this->policyPayload(true) + ['acknowledge_rollout' => true])
            ->assertOk();

        SecurityPolicy::forget();
        $this->assertTrue(SecurityPolicy::requiresTwoFactorForPrivileged());

        // Some staff genuinely enroll on the day. Refusing outright would make a
        // legitimate rollout impossible — so it is a recorded decision instead.
        $entry = AuditLog::query()->where('action', 'like', '%Security policy updated%')->first();
        $this->assertNotNull($entry);
        $this->assertSame('warning', $entry->severity);
    }

    public function test_switching_enforcement_back_off_is_never_gated(): void
    {
        $this->enforceTwoFactor();

        [$superAdmin] = $this->enrolled('super_admin', 'super@mmsc.edu.ph');

        // Backing out of a bad rollout must not itself require a rollout.
        $this->actingAs($superAdmin)
            ->withSession([EnsureTwoFactorSatisfied::VERIFIED => now()->toIso8601String()])
            ->patchJson('/superadmin/policy', $this->policyPayload(false))
            ->assertOk();

        SecurityPolicy::forget();
        $this->assertFalse(SecurityPolicy::requiresTwoFactorForPrivileged());
    }

    public function test_the_rollout_checklist_reports_real_enrollment_rather_than_a_written_list(): void
    {
        $this->user('super_admin', 'super@mmsc.edu.ph');
        $this->user('accounting', 'cashier@mmsc.edu.ph');

        $rollout = SuperAdminPresenter::securityPolicy()['two_factor_rollout'];

        $this->assertSame(2, $rollout['privileged_total']);
        $this->assertSame(0, $rollout['enrolled_count']);
        $this->assertFalse($rollout['owners_ready']);

        // Derived live, so it cannot go stale the way a runbook does.
        $owners = collect($rollout['steps'])->firstWhere('key', 'owners');
        $this->assertFalse($owners['done']);

        // Two steps are things only a person can know. Reported as unknown
        // rather than rendered as a tick nobody earned.
        $this->assertNull(collect($rollout['steps'])->firstWhere('key', 'notice')['done']);
        $this->assertNull(collect($rollout['steps'])->firstWhere('key', 'timing')['done']);
    }

    public function test_a_privileged_role_without_a_second_factor_is_confined_to_enrollment(): void
    {
        $this->enforceTwoFactor();

        $this->actingAs($this->user('registrar', 'privileged@mmsc.edu.ph'))
            ->get('/registrar')
            ->assertRedirect(route('two-factor.setup'));
    }

    public function test_a_role_the_policy_does_not_cover_is_untouched(): void
    {
        $this->enforceTwoFactor();

        // A librarian issuing books is not the Cashier. A second factor imposed
        // on somebody with nothing sensitive to protect is the control everyone
        // learns to work around.
        $this->assertNotContains('library', TwoFactor::requiredRoles());

        $this->actingAs($this->user('library', 'library@mmsc.edu.ph'))
            ->get('/library')
            ->assertOk();
    }

    public function test_with_the_policy_off_nothing_changes(): void
    {
        $this->enforceTwoFactor(false);

        // A school that has not switched enforcement on must not be locked out
        // of its own portal by a deploy.
        $this->actingAs($this->user('registrar', 'privileged@mmsc.edu.ph'))
            ->get('/registrar')
            ->assertOk();
    }

    public function test_the_first_login_gate_runs_before_the_second_factor_gate(): void
    {
        $this->enforceTwoFactor();

        $user = $this->user('registrar', 'privileged@mmsc.edu.ph', ['must_change_password' => true]);

        // A staff member still holding an emailed temporary password has not
        // chosen their FIRST factor yet. Asking for a second one on top of a
        // credential that travelled through an inbox gets the order backwards.
        $this->actingAs($user)->get('/registrar')->assertRedirect(route('password.change'));
    }

    public function test_enrollment_refuses_a_code_that_does_not_match(): void
    {
        $this->enforceTwoFactor();
        $user = $this->user('registrar', 'privileged@mmsc.edu.ph');

        $this->actingAs($user)->get(route('two-factor.setup'))->assertOk();

        $this->actingAs($user->fresh())
            ->post(route('two-factor.setup.store'), ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->assertNull($user->fresh()->two_factor_confirmed_at);
    }

    public function test_a_matching_code_confirms_enrollment_and_issues_recovery_codes(): void
    {
        $this->enforceTwoFactor();
        $user = $this->user('registrar', 'privileged@mmsc.edu.ph');

        $this->actingAs($user)->get(route('two-factor.setup'))->assertOk();
        $secret = (string) $user->fresh()->two_factor_secret;

        $this->actingAs($user->fresh())
            ->post(route('two-factor.setup.store'), ['code' => $this->currentCode($secret)])
            ->assertRedirect(route('two-factor.setup'));

        $user->refresh();

        $this->assertNotNull($user->two_factor_confirmed_at);
        $this->assertCount(
            (int) config('mmsc.security.two_factor.recovery_code_count'),
            (array) $user->two_factor_recovery_codes,
        );
    }

    public function test_the_recovery_codes_are_actually_shown_after_enrolling(): void
    {
        $this->enforceTwoFactor();
        $user = $this->user('registrar', 'privileged@mmsc.edu.ph');

        $this->actingAs($user)->get(route('two-factor.setup'));
        $secret = (string) $user->fresh()->two_factor_secret;

        $this->actingAs($user->fresh())
            ->post(route('two-factor.setup.store'), ['code' => $this->currentCode($secret)]);

        /*
         * Generating codes and never showing them is worse than not having any:
         * the account is enrolled, the person believes they hold a way back in
         * from a lost phone, and they do not. This screen is reached in the
         * enrolled state exactly once, for this.
         */
        $this->actingAs($user->fresh())
            ->get(route('two-factor.setup'))
            ->assertOk()
            ->assertSee('Save Your Recovery Codes')
            ->assertSee((string) ((array) $user->fresh()->two_factor_recovery_codes)[0]);
    }

    public function test_showing_the_recovery_codes_does_not_rotate_the_secret(): void
    {
        $this->enforceTwoFactor();
        $user = $this->user('registrar', 'privileged@mmsc.edu.ph');

        $this->actingAs($user)->get(route('two-factor.setup'));
        $secret = (string) $user->fresh()->two_factor_secret;

        $this->actingAs($user->fresh())
            ->post(route('two-factor.setup.store'), ['code' => $this->currentCode($secret)]);

        $this->actingAs($user->fresh())->get(route('two-factor.setup'))->assertOk();

        // Rotating here would replace the secret the authenticator was just
        // paired with, locking the person out on the very next screen.
        $this->assertSame($secret, (string) $user->fresh()->two_factor_secret);
    }

    public function test_an_enrolled_account_is_challenged_on_a_new_session(): void
    {
        $this->enforceTwoFactor();
        [$user] = $this->enrolled();

        $this->actingAs($user)->get('/registrar')->assertRedirect(route('two-factor.challenge'));
    }

    public function test_a_matching_code_passes_the_challenge(): void
    {
        $this->enforceTwoFactor();
        [$user, $secret] = $this->enrolled();

        $this->actingAs($user)
            ->post(route('two-factor.challenge.store'), ['code' => $this->currentCode($secret)])
            ->assertRedirect();

        $this->actingAs($user)->get('/registrar')->assertOk();
    }

    public function test_a_wrong_code_does_not_pass_the_challenge(): void
    {
        $this->enforceTwoFactor();
        [$user] = $this->enrolled();

        $this->actingAs($user)
            ->post(route('two-factor.challenge.store'), ['code' => '123456'])
            ->assertSessionHasErrors('code');

        $this->actingAs($user)->get('/registrar')->assertRedirect(route('two-factor.challenge'));
    }

    public function test_a_recovery_code_works_once_and_is_spent(): void
    {
        $this->enforceTwoFactor();
        [$user] = $this->enrolled();

        $this->actingAs($user)
            ->post(route('two-factor.challenge.store'), ['code' => 'AAAAA-BBBBB'])
            ->assertRedirect();

        $user->refresh();

        // Spent, not merely checked — a code read off a printed sheet by
        // somebody else must not work a second time.
        $this->assertSame(['CCCCC-DDDDD'], array_values((array) $user->two_factor_recovery_codes));

        $entry = AuditLog::query()->where('action', 'like', '%recovery code%')->first();
        $this->assertNotNull($entry);
        $this->assertSame('warning', $entry->severity);
    }

    public function test_a_spent_recovery_code_is_refused_the_second_time(): void
    {
        $this->enforceTwoFactor();
        [$user] = $this->enrolled();

        $this->actingAs($user)->post(route('two-factor.challenge.store'), ['code' => 'AAAAA-BBBBB']);

        $this->app['session']->flush();

        $this->actingAs($user->fresh())
            ->post(route('two-factor.challenge.store'), ['code' => 'AAAAA-BBBBB'])
            ->assertSessionHasErrors('code');
    }

    public function test_the_gate_runs_before_any_role_or_scope_decision(): void
    {
        $this->enforceTwoFactor();
        [$user] = $this->enrolled('admin', 'privileged@mmsc.edu.ph');

        /*
         * The whole point of a second factor is that the first is no longer
         * sufficient. A gate that ran after the authorization it protects would
         * be decoration — so a privileged JSON endpoint has to refuse mid-
         * challenge rather than answering with the data it guards.
         */
        $this->actingAs($user)
            ->getJson('/admin/sync/accounts')
            ->assertStatus(423)
            ->assertJsonPath('redirect', route('two-factor.challenge'));
    }

    public function test_signing_out_always_works_from_behind_the_gate(): void
    {
        $this->enforceTwoFactor();
        [$user] = $this->enrolled();

        // A screen somebody cannot leave is not a security control.
        $this->actingAs($user)->post('/logout')->assertRedirect(route('portal.login'));
        $this->assertGuest();
    }

    public function test_the_secret_and_recovery_codes_are_never_serialized(): void
    {
        [$user] = $this->enrolled();

        $json = $user->fresh()->toArray();

        $this->assertArrayNotHasKey('two_factor_secret', $json);
        $this->assertArrayNotHasKey('two_factor_recovery_codes', $json);
    }

    public function test_the_secret_is_encrypted_at_rest(): void
    {
        [$user, $secret] = $this->enrolled();

        $raw = \DB::table('users')->where('id', $user->id)->value('two_factor_secret');

        // A dump carrying second-factor secrets in the clear hands over the
        // second factor along with the first.
        $this->assertNotSame($secret, $raw);
        $this->assertStringNotContainsString($secret, (string) $raw);
    }

    public function test_holding_a_second_factor_is_derived_rather_than_stored(): void
    {
        // `mfa_enabled` was a boolean somebody set that nothing enforced. A
        // stored flag beside the timestamp would be two answers to one question
        // with no rule for which wins.
        $this->assertFalse(\Schema::hasColumn('users', 'mfa_enabled'));

        [$user] = $this->enrolled();
        $this->assertTrue(TwoFactor::enrolled($user));
        $this->assertFalse(TwoFactor::enrolled($this->user('library', 'l@mmsc.edu.ph')));
    }

    /* ================================================================
     | Login throttling — the case account lockout cannot see
     |================================================================ */

    public function test_repeated_guesses_at_one_account_are_throttled(): void
    {
        $this->user('registrar', 'privileged@mmsc.edu.ph');

        $limit = (int) config('mmsc.security.login_rate_limit.per_account_attempts');

        foreach (range(1, $limit) as $i) {
            $this->post('/login', ['email' => 'privileged@mmsc.edu.ph', 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => 'privileged@mmsc.edu.ph', 'password' => 'wrong'])
            ->assertSessionHasErrors('login');

        $this->assertStringContainsString(
            'Too many sign-in attempts',
            session('errors')->first('login'),
        );
    }

    public function test_one_password_tried_across_many_accounts_is_caught(): void
    {
        /*
         * THIS IS THE GAP LOCKOUT CANNOT COVER. Every account below sees a
         * single failure, so not one of them ever approaches its lockout
         * threshold, and the attempt is invisible to that control entirely.
         */
        $perIp = (int) config('mmsc.security.login_rate_limit.per_ip_attempts');

        foreach (range(1, $perIp) as $i) {
            User::factory()->create([
                'email' => "staff{$i}@mmsc.edu.ph",
                'role' => 'library',
                'status' => 'Active',
                'password' => Hash::make('password'),
            ]);

            $this->post('/login', ['email' => "staff{$i}@mmsc.edu.ph", 'password' => 'Summer2026']);
        }

        // Not one account is locked...
        $this->assertSame(0, User::where('status', 'Locked')->count());

        // ...and the address is stopped anyway.
        $this->post('/login', ['email' => 'staff1@mmsc.edu.ph', 'password' => 'Summer2026'])
            ->assertSessionHasErrors('login');

        $this->assertStringContainsString('Too many sign-in attempts', session('errors')->first('login'));
    }

    public function test_only_failures_are_counted(): void
    {
        /*
         * A computer lab of forty learners signing in at once is not an attack.
         * A limiter that counted successful sign-ins would lock out the whole
         * room every morning, and a control that punishes ordinary use is one a
         * school switches off within a week.
         */
        foreach (range(1, 40) as $i) {
            $user = User::factory()->create([
                'email' => "learner{$i}@mmsc.edu.ph",
                'role' => 'student',
                'status' => 'Active',
                'password' => Hash::make('password'),
                'must_change_password' => false,
            ]);

            $this->post('/login', ['email' => $user->email, 'password' => 'password'])
                ->assertSessionHasNoErrors();

            $this->post('/logout');
        }
    }

    public function test_a_success_clears_the_account_limiter_but_not_the_address_one(): void
    {
        $this->user('registrar', 'privileged@mmsc.edu.ph');

        $this->post('/login', ['email' => 'privileged@mmsc.edu.ph', 'password' => 'wrong']);
        $this->assertSame(1, RateLimiter::attempts('login:privileged@mmsc.edu.ph|127.0.0.1'));

        $this->post('/login', ['email' => 'privileged@mmsc.edu.ph', 'password' => 'password']);

        $this->assertSame(0, RateLimiter::attempts('login:privileged@mmsc.edu.ph|127.0.0.1'));

        // One success is not evidence the address is not also walking a
        // password down a staff list — otherwise an attacker holding a single
        // valid account could reset the spray limiter at will.
        $this->assertSame(1, RateLimiter::attempts('login-source:127.0.0.1'));
    }

    public function test_a_null_limit_switches_a_limiter_off_rather_than_refusing_everybody(): void
    {
        config(['mmsc.security.login_rate_limit.per_account_attempts' => null]);

        $this->user('registrar', 'privileged@mmsc.edu.ph');

        foreach (range(1, 12) as $i) {
            $response = $this->post('/login', ['email' => 'privileged@mmsc.edu.ph', 'password' => 'wrong']);
        }

        // Refused for the right reason — a bad password, never a throttle.
        $this->assertStringNotContainsString('Too many', session('errors')->first('login'));
    }

    /* ================================================================
     | Login hygiene
     |================================================================ */

    public function test_login_starts_without_required_errors_and_shows_each_once_after_an_empty_submit(): void
    {
        $initialPage = $this->get('/portal-login')->assertOk()->getContent();

        $this->assertStringContainsString("emailError: ''", $initialPage);
        $this->assertStringContainsString("passwordError: ''", $initialPage);
        $this->assertStringContainsString('id="email-error" data-form-error x-cloak x-show="emailError"', $initialPage);
        $this->assertStringContainsString('id="password-error" data-form-error x-cloak x-show="passwordError"', $initialPage);

        $submittedPage = $this->followingRedirects()
            ->from('/portal-login')
            ->post('/login', [])
            ->assertOk()
            ->getContent();

        $this->assertSame(2, substr_count($submittedPage, 'Email is required.'));
        $this->assertSame(2, substr_count($submittedPage, 'Password is required.'));
    }

    public function test_login_role_tabs_do_not_submit_the_form(): void
    {
        $page = $this->get('/portal-login')->assertOk()->getContent();

        $this->assertSame(
            3,
            preg_match_all('/<button type="button" @click="role = \'(?:student|parent|staff)\'"/', $page),
        );
    }

    public function test_invalid_email_is_rejected_before_authentication_with_field_errors(): void
    {
        $this->from('/portal-login')
            ->post('/login', ['email' => 'ASDD@DADSADASD', 'password' => ''])
            ->assertRedirect('/portal-login')
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertSame('Please enter a valid email address.', session('errors')->first('email'));
        $this->assertSame('Password is required.', session('errors')->first('password'));
        $this->assertFalse(session('errors')->has('login'));
        $this->assertGuest();
    }

    public function test_rejected_credentials_render_as_a_general_alert_and_keep_only_the_email(): void
    {
        $this->from('/portal-login')
            ->post('/login', ['email' => 'nobody@school.com', 'password' => 'wrong'])
            ->assertRedirect('/portal-login')
            ->assertSessionHasErrors('login');

        $this->assertSame('Those credentials don\'t match our records.', session('errors')->first('login'));
        $this->assertFalse(session('errors')->has('email'));
        $this->assertFalse(session('errors')->has('password'));
        $page = $this->get('/portal-login')->assertOk()->getContent();

        $this->assertStringContainsString('loginError:', $page);
        $this->assertStringContainsString('x-text="loginError"', $page);
        $this->assertStringContainsString('value="nobody@school.com"', $page);
        $this->assertStringNotContainsString('name="password" value=', $page);
        $this->assertStringContainsString('role="alert"', $page);
    }

    public function test_an_unknown_account_and_a_wrong_password_fail_identically(): void
    {
        $this->user('registrar', 'privileged@mmsc.edu.ph');

        $this->post('/login', ['email' => 'privileged@mmsc.edu.ph', 'password' => 'wrong']);
        $wrongPassword = session('errors')->first('login');

        $this->app['session']->flush();

        $this->post('/login', ['email' => 'nobody@mmsc.edu.ph', 'password' => 'wrong']);
        $noSuchAccount = session('errors')->first('login');

        // Never "no such account" versus "wrong password" — the difference is
        // an enumeration oracle for anybody who cares to read it.
        $this->assertSame($wrongPassword, $noSuchAccount);
    }

    public function test_the_session_id_changes_on_a_successful_sign_in(): void
    {
        $user = $this->user('library', 'library@mmsc.edu.ph');

        $this->get('/portal-login');
        $before = session()->getId();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        // Laravel does not do this inside Auth::attempt — it is on the
        // application, and a hand-rolled login flow is exactly where the
        // default gets silently skipped.
        $this->assertNotSame($before, session()->getId());
    }

    /* ================================================================
     | Backups at rest
     |================================================================ */

    public function test_a_dump_is_encrypted_and_round_trips_exactly(): void
    {
        [$plain, $enc, $out] = $this->cipherPaths();

        file_put_contents($plain, str_repeat("INSERT INTO students VALUES (1,'Dela Cruz');\n", 40000));

        BackupCipher::encryptFile($plain, $enc);

        $this->assertTrue(BackupCipher::isEncrypted($enc));
        $this->assertStringNotContainsString('Dela Cruz', file_get_contents($enc));

        BackupCipher::decryptFile($enc, $out);

        $this->assertSame(hash_file('sha256', $plain), hash_file('sha256', $out));
    }

    public function test_a_truncated_backup_is_refused_rather_than_restored(): void
    {
        /*
         * THE ONE FAILURE IN THIS MODULE THAT WOULD LOOK LIKE SUCCESS. A dump
         * cut short is the classic way a half-written backup appears complete;
         * restoring one leaves the school with part of its database and no
         * indication which part.
         */
        [$plain, $enc] = $this->cipherPaths();

        file_put_contents($plain, str_repeat("INSERT INTO students VALUES (1);\n", 40000));
        BackupCipher::encryptFile($plain, $enc);

        $handle = fopen($enc, 'r+');
        ftruncate($handle, filesize($enc) - 4096);
        fclose($handle);

        $this->expectException(\RuntimeException::class);
        BackupCipher::decryptFile($enc, $plain.'.out');
    }

    public function test_an_altered_backup_is_refused(): void
    {
        [$plain, $enc] = $this->cipherPaths();

        file_put_contents($plain, str_repeat("INSERT INTO students VALUES (1);\n", 40000));
        BackupCipher::encryptFile($plain, $enc);

        $handle = fopen($enc, 'r+');
        fseek($handle, 2048);
        fwrite($handle, 'X');
        fclose($handle);

        $this->expectException(\RuntimeException::class);
        BackupCipher::decryptFile($enc, $plain.'.out');
    }

    public function test_an_empty_dump_still_produces_a_verifiable_file(): void
    {
        [$plain, $enc, $out] = $this->cipherPaths();

        file_put_contents($plain, '');
        BackupCipher::encryptFile($plain, $enc);
        BackupCipher::decryptFile($enc, $out);

        // "Nothing was written" must not be indistinguishable from "the file
        // ended here".
        $this->assertSame('', file_get_contents($out));
    }

    public function test_the_capability_report_says_whether_backups_are_encrypted(): void
    {
        $this->assertArrayHasKey('encrypted', BackupService::capability());
        $this->assertTrue(BackupService::capability()['encrypted']);

        config(['mmsc.backup.encrypt' => false]);
        $this->assertFalse(BackupService::capability()['encrypted']);
    }

    public function test_a_restore_is_wrapped_in_one_transaction_that_aborts_on_the_first_error(): void
    {
        $command = BackupService::restoreCommand([
            'host' => 'db', 'port' => 5432, 'username' => 'u', 'database' => 'd', 'password' => 'p',
        ], '/tmp/dump.sql');

        $this->assertContains('--single-transaction', $command);

        // The half people leave off, and the half that makes the first one work
        // at all: without it psql never aborts, so the transaction always
        // reaches a successful COMMIT no matter what failed inside it.
        $this->assertContains('--variable=ON_ERROR_STOP=1', $command);
    }

    /* ================================================================
     | Transport
     |================================================================ */

    public function test_https_is_forced_when_the_deployment_says_so(): void
    {
        config(['app.force_https' => true]);

        (new AppServiceProvider($this->app))->boot();

        // The TLS certificate the System Information screen reports describes
        // the connection a browser happened to make. This is the application
        // insisting on one — the gap that matters behind a proxy which
        // terminates TLS and forwards plain HTTP.
        $this->assertStringStartsWith('https://', URL::to('/portal-login'));
    }

    public function test_https_is_not_forced_in_local_development(): void
    {
        // `php artisan serve` has no certificate, and forcing the scheme there
        // breaks every asset on the page.
        $this->assertFalse((bool) config('app.force_https'));
    }

    /* ================= helpers ================= */

    /** @return array{0: string, 1: string, 2: string} */
    private function cipherPaths(): array
    {
        $dir = storage_path('app/private/test-backups');

        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $stem = $dir.'/'.uniqid('bk', true);

        return [$stem.'.sql', $stem.'.enc', $stem.'.out'];
    }

    protected function tearDown(): void
    {
        $dir = storage_path('app/private/test-backups');

        if (is_dir($dir)) {
            array_map('unlink', glob($dir.'/*') ?: []);
            @rmdir($dir);
        }

        parent::tearDown();
    }
}
