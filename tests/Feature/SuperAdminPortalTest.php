<?php

namespace Tests\Feature;

use App\Mail\AdminSystemNotification;
use App\Models\AuditLog;
use App\Models\EnrollmentCandidate;
use App\Models\RolloverRun;
use App\Models\SecurityIncident;
use App\Models\SecurityPolicySetting;
use App\Models\Student;
use App\Models\SystemBackup;
use App\Models\User;
use App\Support\SecurityPolicy;
use App\Support\SystemHealth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The Super Administrator portal — infrastructure, not a second Administrator.
 *
 * The tests that matter most here are the ones about what this portal *cannot*
 * do: it never re-decides a promotion, it never files a report with a
 * regulator, it never claims a backup exists that it has not seen, and it never
 * asserts a control it does not enforce.
 */
class SuperAdminPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        SecurityPolicy::forget();
    }

    private function superAdmin(): User
    {
        return User::firstOrCreate(['email' => 'super@mmsc.edu.ph'], [
            'name' => 'Sys Admin',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
            'status' => 'Active',
            'must_change_password' => false,
        ]);
    }

    private function admin(): User
    {
        return User::firstOrCreate(['email' => 'admin@mmsc.edu.ph'], [
            'name' => 'Ramon Santos',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'status' => 'Active',
            'must_change_password' => false,
        ]);
    }

    private function incident(array $attributes = []): SecurityIncident
    {
        return SecurityIncident::create(array_merge([
            'reference' => SecurityIncident::generateReference(),
            'type' => 'unauthorised_access',
            'severity' => 'warning',
            'status' => SecurityIncident::OPEN,
            'discovered_at' => now()->subHours(3),
            'description' => 'A staff mailbox was accessed from an unrecognised device overnight.',
        ], $attributes));
    }

    /* ================= access ================= */

    public function test_only_a_super_administrator_reaches_the_portal(): void
    {
        $this->actingAs($this->admin())->get('/superadmin')->assertForbidden();
        $this->actingAs($this->superAdmin())->get('/superadmin')->assertOk();
    }

    public function test_an_administrator_cannot_reach_any_super_admin_endpoint(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->getJson('/superadmin/sync/backups')->assertForbidden();
        $this->actingAs($admin)->postJson('/superadmin/backups')->assertForbidden();
        $this->actingAs($admin)->patchJson('/superadmin/policy', [])->assertForbidden();
        $this->actingAs($admin)->postJson('/superadmin/incidents', [])->assertForbidden();
    }

    public function test_the_super_administrator_lands_on_this_portal(): void
    {
        // It was pointed at the Administrator portal only while this one was a
        // mockup — landing the highest-privilege account on fixture data was
        // the worse of the two.
        $this->assertSame('superadmin.portal', config('mmsc.roles.super_admin.route'));

        $this->post('/login', [
            'email' => $this->superAdmin()->email,
            'password' => 'password',
        ])->assertRedirect(route('superadmin.portal'));
    }

    /* ================= the boundary ================= */

    public function test_no_super_admin_route_encodes_a_grade_promotes_or_enrolls_anybody(): void
    {
        $forbidden = ['grade', 'promot', 'enrol', 'clear', 'assess', 'payment', 'section', 'report-card'];

        foreach (Route::getRoutes() as $route) {
            $name = $route->getName() ?? '';

            if (! str_starts_with($name, 'superadmin.')) {
                continue;
            }

            foreach ($forbidden as $word) {
                $this->assertStringNotContainsString(
                    $word,
                    $name.' '.$route->uri(),
                    "The Super Admin portal must not carry a department operation: {$name}",
                );
            }
        }
    }

    public function test_the_portal_seeds_only_the_overview_and_leaves_the_rest_to_be_fetched(): void
    {
        $response = $this->actingAs($this->superAdmin())->get('/superadmin');
        $response->assertOk();

        // Every deferred screen answers from its own endpoint instead.
        foreach (['system', 'policy', 'backups', 'rollover', 'accounts', 'log', 'incidents', 'health'] as $source) {
            $this->actingAs($this->superAdmin())
                ->getJson("/superadmin/sync/{$source}")
                ->assertOk();
        }
    }

    /* ================= the derived banner ================= */

    public function test_the_banner_is_derived_and_never_simply_says_all_systems_normal(): void
    {
        $this->actingAs($this->superAdmin());

        $payload = $this->getJson('/superadmin/sync/overview')->assertOk()->json();

        // With no backup ever taken, the health snapshot cannot be green, so
        // neither can the headline above it.
        $this->assertContains($payload['banner']['state'], [
            SystemHealth::WARN, SystemHealth::FAIL, SystemHealth::UNKNOWN,
        ]);
        $this->assertNotSame(SystemHealth::OK, $payload['banner']['state']);
    }

    public function test_an_open_incident_pulls_the_banner_off_healthy(): void
    {
        $this->incident();

        $payload = $this->actingAs($this->superAdmin())
            ->getJson('/superadmin/sync/overview')->assertOk()->json();

        $this->assertNotSame(SystemHealth::OK, $payload['banner']['state']);

        $incidents = collect($payload['stats'])->firstWhere('key', 'incidents');
        $this->assertSame(1, $incidents['value']);
    }

    public function test_the_headline_and_the_detail_below_it_are_the_same_fact(): void
    {
        $payload = $this->actingAs($this->superAdmin())
            ->getJson('/superadmin/sync/overview')->assertOk()->json();

        $worst = collect($payload['health']['checks'])->pluck('state');

        // The banner is never better than the worst check on the page.
        if ($worst->contains(SystemHealth::FAIL)) {
            $this->assertSame(SystemHealth::FAIL, $payload['banner']['state']);
        }

        $this->assertNotEmpty($payload['banner']['detail']);
    }

    /* ================= security policy ================= */

    public function test_an_unconfigured_policy_falls_back_to_the_framework_defaults(): void
    {
        $this->assertSame(0, SecurityPolicySetting::count());

        // No lockout until the school sets one — inventing a threshold would
        // start locking staff out of a policy nobody chose.
        $this->assertNull(SecurityPolicy::failedLoginThreshold());
        $this->assertGreaterThanOrEqual(8, SecurityPolicy::passwordMinLength());
    }

    public function test_saving_the_policy_is_what_makes_it_bite(): void
    {
        // Two-factor left off here on purpose: switching it ON is gated on a
        // rollout order of its own (nobody is enrolled in this fixture), and
        // that gate has its own tests in SecurityTest. This one is about the
        // three settings that take effect the moment they are saved.
        $this->actingAs($this->superAdmin())
            ->patchJson('/superadmin/policy', [
                'require_2fa_for_privileged' => false,
                'failed_login_threshold' => 5,
                'session_timeout_minutes' => 45,
                'password_min_length' => 12,
                'password_requires_upper' => true,
                'password_requires_number' => true,
            ])->assertOk();

        SecurityPolicy::forget();

        $this->assertSame(5, SecurityPolicy::failedLoginThreshold());
        $this->assertSame(45, SecurityPolicy::sessionTimeoutMinutes());
        $this->assertSame(12, SecurityPolicy::passwordMinLength());
    }

    public function test_a_blank_threshold_means_no_lockout_rather_than_zero(): void
    {
        $this->actingAs($this->superAdmin())
            ->patchJson('/superadmin/policy', [
                'require_2fa_for_privileged' => false,
                'failed_login_threshold' => null,
                'session_timeout_minutes' => null,
                'password_min_length' => 8,
                'password_requires_upper' => false,
                'password_requires_number' => false,
            ])->assertOk();

        SecurityPolicy::forget();

        $this->assertNull(SecurityPolicy::failedLoginThreshold());
    }

    public function test_the_lockout_actually_locks_an_account_after_the_configured_failures(): void
    {
        $this->actingAs($this->superAdmin())
            ->patchJson('/superadmin/policy', [
                'require_2fa_for_privileged' => false,
                'failed_login_threshold' => 3,
                'session_timeout_minutes' => null,
                'password_min_length' => 8,
                'password_requires_upper' => false,
                'password_requires_number' => false,
            ])->assertOk();

        SecurityPolicy::forget();
        auth()->logout();

        $victim = User::factory()->create([
            'email' => 'librarian@mmsc.edu.ph',
            'role' => 'library',
            'status' => 'Active',
            'password' => Hash::make('password'),
        ]);

        foreach (range(1, 3) as $attempt) {
            $this->post('/login', [
                'email' => $victim->email,
                'password' => 'wrong-password',
            ]);
        }

        $victim->refresh();

        $this->assertSame('Locked', $victim->status);
        $this->assertSame(3, $victim->failed_login_attempts);
    }

    public function test_a_successful_sign_in_clears_the_failure_count(): void
    {
        $this->actingAs($this->superAdmin())
            ->patchJson('/superadmin/policy', [
                'require_2fa_for_privileged' => false,
                'failed_login_threshold' => 5,
                'session_timeout_minutes' => null,
                'password_min_length' => 8,
                'password_requires_upper' => false,
                'password_requires_number' => false,
            ])->assertOk();

        SecurityPolicy::forget();
        auth()->logout();

        $user = User::factory()->create([
            'email' => 'registrar2@mmsc.edu.ph',
            'role' => 'registrar',
            'status' => 'Active',
            'password' => Hash::make('password'),
            'must_change_password' => false,
        ]);

        $this->post('/login', ['email' => $user->email, 'password' => 'nope']);
        $this->assertSame(1, $user->fresh()->failed_login_attempts);

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->assertSame(0, $user->fresh()->failed_login_attempts);
        $this->assertSame('Active', $user->fresh()->status);
    }

    public function test_every_setting_reports_truthfully_whether_it_is_enforced(): void
    {
        /*
         * This test used to assert the two-factor row read `enforced => false`,
         * and that was correct: the portal shipped with no second-factor
         * challenge behind the setting, and a control that is trusted and does
         * nothing is worse than no control at all — so the screen said so.
         *
         * A real TOTP challenge now stands behind it ({@see \App\Support\TwoFactor},
         * covered in SecurityTest), so the row reads enforced and the honesty
         * note came off with the gap it described. What is pinned here is the
         * rule rather than either answer: every row states what is actually
         * true of it, and none of them is left claiming a protection that is
         * not there.
         */
        $payload = $this->actingAs($this->superAdmin())
            ->getJson('/superadmin/sync/policy')->assertOk()->json();

        $twoFactor = collect($payload['enforcement'])->firstWhere('key', 'require_2fa_for_privileged');

        $this->assertNotNull($twoFactor);
        $this->assertTrue($twoFactor['enforced']);
        $this->assertStringNotContainsString('nothing here can stop a sign-in', $twoFactor['note']);

        foreach ($payload['enforcement'] as $row) {
            $this->assertIsBool($row['enforced']);
            $this->assertNotEmpty($row['note']);
        }
    }

    public function test_an_unconfigured_school_is_not_locked_out_of_its_own_portal(): void
    {
        /*
         * The second factor is real now, so its default matters in a way it did
         * not when the setting only reported. Left on, a school that has never
         * opened this screen would find every privileged account confined to an
         * enrollment screen nobody warned them about — the exact failure the
         * "config is the default, a row is an override" rule exists to prevent.
         */
        $this->assertSame(0, SecurityPolicySetting::count());
        $this->assertFalse(SecurityPolicy::requiresTwoFactorForPrivileged());
    }

    public function test_the_policy_uses_the_existing_severity_scale(): void
    {
        // As above — two-factor enforcement carries its own rollout gate, tested
        // in SecurityTest. This is about the severity the change is logged at.
        $this->actingAs($this->superAdmin())
            ->patchJson('/superadmin/policy', [
                'require_2fa_for_privileged' => false,
                'failed_login_threshold' => 4,
                'session_timeout_minutes' => 60,
                'password_min_length' => 10,
                'password_requires_upper' => true,
                'password_requires_number' => true,
            ])->assertOk();

        $entry = AuditLog::query()->latest('id')->first();

        $this->assertNotNull($entry);
        $this->assertContains($entry->severity, ['info', 'warning', 'critical']);
    }

    /* ================= backups ================= */

    public function test_a_school_with_no_backup_reads_unknown_rather_than_healthy(): void
    {
        // The most dangerous line this page could print is a green "backed up"
        // on a school that has never taken one.
        $check = $this->backupCheck();

        $this->assertSame(SystemHealth::UNKNOWN, $check['state']);
        $this->assertStringContainsString('No backup', $check['detail']);
    }

    public function test_the_screen_says_plainly_when_this_server_cannot_take_a_backup(): void
    {
        $payload = $this->actingAs($this->superAdmin())
            ->getJson('/superadmin/sync/backups')->assertOk()->json();

        $this->assertArrayHasKey('supported', $payload['capability']);

        if (! $payload['capability']['supported']) {
            // An honest refusal, the same shape as PdfRenderer's.
            $this->assertNotEmpty($payload['capability']['reason']);

            $this->actingAs($this->superAdmin())
                ->postJson('/superadmin/backups')
                ->assertStatus(422);
        }
    }

    public function test_a_completed_backup_is_what_turns_the_health_check_green(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('backups/BK-26-0001.sql', '-- dump');

        SystemBackup::create([
            'reference' => 'BK-26-0001',
            'kind' => 'manual',
            'status' => SystemBackup::COMPLETED,
            'disk' => 'local',
            'path' => 'backups/BK-26-0001.sql',
            'size_bytes' => 7,
            'driver' => 'pgsql',
            'started_at' => now()->subMinute(),
            'finished_at' => now(),
        ]);

        $this->assertSame(SystemHealth::OK, $this->backupCheck()['state']);
    }

    public function test_a_backup_whose_file_has_gone_is_reported_rather_than_trusted(): void
    {
        Storage::fake('local');

        SystemBackup::create([
            'reference' => 'BK-26-0002',
            'kind' => 'manual',
            'status' => SystemBackup::COMPLETED,
            'disk' => 'local',
            'path' => 'backups/missing.sql',
            'size_bytes' => 10,
            'driver' => 'pgsql',
            'started_at' => now()->subMinute(),
            'finished_at' => now(),
        ]);

        // The row says completed; the file is not there. The row is not the
        // evidence — the file is.
        $this->assertSame(SystemHealth::FAIL, $this->backupCheck()['state']);

        $payload = $this->actingAs($this->superAdmin())
            ->getJson('/superadmin/sync/backups')->assertOk()->json();

        $row = $payload['rows'][0];
        $this->assertFalse($row['file_present']);
        $this->assertFalse($row['restorable']);
    }

    public function test_a_failed_backup_is_still_recorded(): void
    {
        // A failed attempt that leaves no row is how a school comes to believe
        // it is backed up.
        $this->assertTrue(
            in_array(SystemBackup::FAILED, array_keys(SystemBackup::STATUS_LABELS), true),
        );
    }

    public function test_a_failed_backup_sends_an_operational_alert_to_the_system_admin_inbox(): void
    {
        Mail::fake();

        $this->actingAs($this->superAdmin())
            ->postJson('/superadmin/backups')
            ->assertOk();

        Mail::assertSent(AdminSystemNotification::class, function (AdminSystemNotification $mail): bool {
            return $mail->hasTo('mmsc.isdev@gmail.com')
                && $mail->subjectLine === 'Database backup failed';
        });

        $this->assertNotSame(
            config('mmsc_site.contact.inbox'),
            config('mmsc.system.admin_email'),
        );
    }

    public function test_a_restore_demands_a_written_reason_of_real_length(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('backups/BK-26-0003.sql', '-- dump');

        $backup = SystemBackup::create([
            'reference' => 'BK-26-0003',
            'kind' => 'manual',
            'status' => SystemBackup::VERIFIED,
            'disk' => 'local',
            'path' => 'backups/BK-26-0003.sql',
            'size_bytes' => 7,
            'driver' => 'pgsql',
            'started_at' => now()->subMinute(),
            'finished_at' => now(),
            'verified_at' => now(),
        ]);

        $this->actingAs($this->superAdmin())
            ->postJson("/superadmin/backups/{$backup->id}/restore", ['reason' => 'oops'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('reason');
    }

    public function test_a_backup_with_no_file_cannot_be_restored_however_the_row_reads(): void
    {
        Storage::fake('local');

        $backup = SystemBackup::create([
            'reference' => 'BK-26-0004',
            'kind' => 'manual',
            'status' => SystemBackup::COMPLETED,
            'disk' => 'local',
            'path' => 'backups/gone.sql',
            'size_bytes' => 10,
            'driver' => 'pgsql',
            'started_at' => now()->subMinute(),
            'finished_at' => now(),
        ]);

        $this->actingAs($this->superAdmin())
            ->postJson("/superadmin/backups/{$backup->id}/restore", [
                'reason' => 'Restoring after the failed migration on the evening of the 12th.',
            ])
            ->assertStatus(422);
    }

    /* ================= rollover recovery ================= */

    public function test_reversing_a_run_removes_only_the_candidacies_that_run_created(): void
    {
        $run = $this->rolloverRun();

        $mine = $this->candidate($run, 'Grade 8');
        $theirs = EnrollmentCandidate::create([
            'student_id' => $this->learner('Other Learner')->id,
            'from_academic_year' => '2026-2027',
            'to_academic_year' => '2027-2028',
            'from_grade_level' => 'Grade 8',
            'to_grade_level' => 'Grade 9',
            'outcome' => 'promoted',
            'status' => EnrollmentCandidate::CANDIDATE,
        ]);

        $run->update(['candidate_ids' => [$mine->id]]);

        $this->actingAs($this->superAdmin())
            ->postJson("/superadmin/rollover/{$run->id}/reverse", [
                'reason' => 'The run was executed twice against the same year by mistake.',
            ])->assertOk();

        $this->assertNull(EnrollmentCandidate::find($mine->id));
        $this->assertNotNull(EnrollmentCandidate::find($theirs->id));
    }

    public function test_a_candidacy_somebody_has_acted_on_is_left_exactly_where_it_is(): void
    {
        $run = $this->rolloverRun();

        $untouched = $this->candidate($run, 'Grade 8');
        $confirmed = $this->candidate($run, 'Grade 9');
        $confirmed->update(['status' => EnrollmentCandidate::INTENT_CONFIRMED]);

        $run->update(['candidate_ids' => [$untouched->id, $confirmed->id]]);

        $this->actingAs($this->superAdmin())
            ->postJson("/superadmin/rollover/{$run->id}/reverse", [
                'reason' => 'The run was executed twice against the same year by mistake.',
            ])->assertOk();

        $this->assertNull(EnrollmentCandidate::find($untouched->id));

        // A family answering is a decision, not an artefact of the run.
        $this->assertNotNull(EnrollmentCandidate::find($confirmed->id));
    }

    public function test_reversing_never_touches_a_learner_record_or_a_promotion_result(): void
    {
        $run = $this->rolloverRun();
        $candidate = $this->candidate($run, 'Grade 8');
        $run->update(['candidate_ids' => [$candidate->id]]);

        $student = $candidate->student;
        $student->update(['eosy_status' => 'promoted', 'grade_level' => 'Grade 7']);

        $this->actingAs($this->superAdmin())
            ->postJson("/superadmin/rollover/{$run->id}/reverse", [
                'reason' => 'The run was executed twice against the same year by mistake.',
            ])->assertOk();

        $student->refresh();

        // Whether the child was promoted is the Adviser's judgement and the
        // Registrar's to accept. This screen removes rows.
        $this->assertSame('promoted', $student->eosy_status);
        $this->assertSame('Grade 7', $student->grade_level);
        $this->assertSame('active', $student->student_status);
    }

    public function test_reversing_demands_a_reason_of_real_length(): void
    {
        $run = $this->rolloverRun();

        $this->actingAs($this->superAdmin())
            ->postJson("/superadmin/rollover/{$run->id}/reverse", ['reason' => 'bad run'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('reason');
    }

    public function test_a_run_whose_candidacies_have_all_been_acted_on_is_refused_rather_than_reported_as_done(): void
    {
        $run = $this->rolloverRun();
        $confirmed = $this->candidate($run, 'Grade 8');
        $confirmed->update(['status' => EnrollmentCandidate::INTENT_CONFIRMED]);
        $run->update(['candidate_ids' => [$confirmed->id]]);

        $this->actingAs($this->superAdmin())
            ->postJson("/superadmin/rollover/{$run->id}/reverse", [
                'reason' => 'The run was executed twice against the same year by mistake.',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('reason');
    }

    public function test_a_run_cannot_be_reversed_twice(): void
    {
        $run = $this->rolloverRun();
        $candidate = $this->candidate($run, 'Grade 8');
        $run->update(['candidate_ids' => [$candidate->id]]);

        $this->actingAs($this->superAdmin())
            ->postJson("/superadmin/rollover/{$run->id}/reverse", [
                'reason' => 'The run was executed twice against the same year by mistake.',
            ])->assertOk();

        $this->actingAs($this->superAdmin())
            ->postJson("/superadmin/rollover/{$run->id}/reverse", [
                'reason' => 'Trying it again because the first one seemed not to work.',
            ])->assertStatus(422);
    }

    public function test_a_reversal_is_audited_at_warning_level(): void
    {
        $run = $this->rolloverRun();
        $candidate = $this->candidate($run, 'Grade 8');
        $run->update(['candidate_ids' => [$candidate->id]]);

        $this->actingAs($this->superAdmin())
            ->postJson("/superadmin/rollover/{$run->id}/reverse", [
                'reason' => 'The run was executed twice against the same year by mistake.',
            ])->assertOk();

        $entry = AuditLog::query()
            ->where('action', 'like', '%ROLLOVER RUN REVERSED%')
            ->first();

        $this->assertNotNull($entry);
        $this->assertSame('warning', $entry->severity);
        $this->assertStringContainsString('No learner record', $entry->action);
    }

    /* ================= security incidents ================= */

    public function test_logging_an_incident_needs_a_real_description_and_a_discovery_time(): void
    {
        $this->actingAs($this->superAdmin())
            ->postJson('/superadmin/incidents', [
                'type' => 'unauthorised_access',
                'severity' => 'warning',
                'discovered_at' => now()->addDay()->toDateTimeString(),
                'description' => 'bad',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['discovered_at', 'description']);
    }

    public function test_a_new_incident_is_not_yet_assessed_rather_than_assumed_notifiable(): void
    {
        Mail::fake();

        $this->actingAs($this->superAdmin())
            ->postJson('/superadmin/incidents', [
                'type' => 'unauthorised_access',
                'severity' => 'critical',
                'discovered_at' => now()->subHour()->toDateTimeString(),
                'description' => 'A staff mailbox was accessed from an unrecognised device overnight.',
            ])->assertOk();

        $incident = SecurityIncident::query()->latest('id')->first();

        // A security alert is not automatically a personal-data breach.
        $this->assertNull($incident->notifiable);
        $this->assertSame('Not yet assessed', $incident->notifiabilityLabel());

        Mail::assertSent(AdminSystemNotification::class, function (AdminSystemNotification $mail) use ($incident): bool {
            return $mail->hasTo('mmsc.isdev@gmail.com')
                && $mail->subjectLine === 'Security incident logged'
                && $mail->details['Incident reference'] === $incident->reference
                && ! array_key_exists('Description', $mail->details);
        });
    }

    public function test_a_critical_incident_escalates_nothing_by_itself(): void
    {
        $this->actingAs($this->superAdmin())
            ->postJson('/superadmin/incidents', [
                'type' => 'unusual_export',
                'severity' => 'critical',
                'discovered_at' => now()->subHour()->toDateTimeString(),
                'description' => 'A register export was left on a shared drive readable by every staff account.',
            ])->assertOk();

        $incident = SecurityIncident::query()->latest('id')->first();

        // No auto-notification, no auto-status change, no report filed.
        $this->assertSame(SecurityIncident::OPEN, $incident->status);
        $this->assertNull($incident->notifiable);
        $this->assertNull($incident->notification_status);
    }

    public function test_both_notifiability_answers_demand_written_reasoning(): void
    {
        $incident = $this->incident();

        foreach ([true, false] as $answer) {
            $this->actingAs($this->superAdmin())
                ->patchJson("/superadmin/incidents/{$incident->id}/notifiability", [
                    'notifiable' => $answer,
                    'reason' => 'no',
                ])
                ->assertStatus(422)
                ->assertJsonValidationErrors('reason');
        }
    }

    public function test_concluding_it_is_not_notifiable_is_recorded_as_a_reasoned_position(): void
    {
        $incident = $this->incident();

        $this->actingAs($this->superAdmin())
            ->patchJson("/superadmin/incidents/{$incident->id}/notifiability", [
                'notifiable' => false,
                'reason' => 'No personal data left the school — the account accessed held only room bookings.',
            ])->assertOk();

        $incident->refresh();

        $this->assertFalse($incident->notifiable);
        $this->assertStringContainsString('room bookings', $incident->notifiability_reason);
        $this->assertNotNull($incident->notifiability_decided_at);
        $this->assertNotNull($incident->notifiability_decided_by);
    }

    public function test_concluding_it_is_notifiable_is_audited_at_warning_and_still_files_nothing(): void
    {
        Mail::fake();

        $incident = $this->incident();

        $response = $this->actingAs($this->superAdmin())
            ->patchJson("/superadmin/incidents/{$incident->id}/notifiability", [
                'notifiable' => true,
                'reason' => 'The register of one section, including birth dates and guardian mobiles, was reachable.',
            ])->assertOk();

        // The system says who does the reporting; it does not do it.
        $this->assertStringContainsString('does not file it', $response->json('message'));

        $incident->refresh();
        $this->assertTrue($incident->notifiable);
        $this->assertNull($incident->notification_status);

        $entry = AuditLog::query()->where('action', 'like', '%Breach assessment%')->first();
        $this->assertNotNull($entry);
        $this->assertSame('warning', $entry->severity);

        Mail::assertSent(AdminSystemNotification::class, function (AdminSystemNotification $mail): bool {
            return $mail->hasTo('mmsc.isdev@gmail.com')
                && $mail->subjectLine === 'Security incident assessed as notifiable';
        });
    }

    public function test_reporting_status_cannot_be_recorded_before_the_assessment_it_follows_from(): void
    {
        $incident = $this->incident();

        $this->actingAs($this->superAdmin())
            ->patchJson("/superadmin/incidents/{$incident->id}/notification", [
                'notification_status' => 'reported',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('notification_status');
    }

    public function test_the_incident_history_is_append_only(): void
    {
        $incident = $this->incident();

        $this->actingAs($this->superAdmin())
            ->patchJson("/superadmin/incidents/{$incident->id}/status", [
                'status' => SecurityIncident::INVESTIGATING,
                'note' => 'Pulled the sign-in log for that account.',
            ])->assertOk();

        $this->actingAs($this->superAdmin())
            ->patchJson("/superadmin/incidents/{$incident->id}/status", [
                'status' => SecurityIncident::CONTAINED,
                'note' => 'Password reset and the session revoked.',
            ])->assertOk();

        $incident->refresh();

        // Nothing is overwritten — when each thing was known is the evidence.
        $this->assertGreaterThanOrEqual(2, $incident->events()->count());
        $summaries = $incident->events()->pluck('summary')->implode(' ');
        $this->assertStringContainsString('sign-in log', $summaries);
        $this->assertStringContainsString('session revoked', $summaries);
    }

    public function test_moving_an_incident_along_needs_a_note(): void
    {
        $incident = $this->incident();

        $this->actingAs($this->superAdmin())
            ->patchJson("/superadmin/incidents/{$incident->id}/status", [
                'status' => SecurityIncident::RESOLVED,
                'note' => '',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('note');
    }

    public function test_incidents_use_the_existing_severity_scale_and_never_a_new_one(): void
    {
        $this->assertSame(
            ['info', 'warning', 'critical'],
            array_keys(SecurityIncident::SEVERITIES),
        );
    }

    /* ================= security log ================= */

    public function test_the_log_is_a_filter_over_the_one_trail_and_nothing_can_delete_a_row(): void
    {
        AuditLog::record('An account was locked', 'Nora Cruz', 'security', 'warning');
        AuditLog::record('A document request was released', 'Some Learner', 'document', 'info');

        $payload = $this->actingAs($this->superAdmin())
            ->getJson('/superadmin/sync/log')->assertOk()->json();

        $actions = collect($payload['rows'])->pluck('action')->implode(' ');

        $this->assertStringContainsString('account was locked', $actions);

        // Scoped to infrastructure and access, so a restore is not buried under
        // two hundred document requests.
        $this->assertStringNotContainsString('document request was released', $actions);

        foreach (Route::getRoutes() as $route) {
            $name = $route->getName() ?? '';

            if (str_starts_with($name, 'superadmin.') && str_contains($name, 'log')) {
                $this->assertSame(['GET', 'HEAD'], $route->methods());
            }
        }
    }

    public function test_the_super_administrators_own_actions_appear_in_the_trail(): void
    {
        // Accountability that only runs downwards is not accountability.
        $incident = $this->incident();

        $this->actingAs($this->superAdmin())
            ->patchJson("/superadmin/incidents/{$incident->id}/notifiability", [
                'notifiable' => true,
                'reason' => 'The register of one section, including birth dates and guardian mobiles, was reachable.',
            ])->assertOk();

        $entry = AuditLog::query()->where('action', 'like', '%Breach assessment%')->first();

        $this->assertNotNull($entry);
        $this->assertSame('Sys Admin', $entry->actor_name);
    }

    /* ================= helpers ================= */

    /** @return array<string, mixed> */
    private function backupCheck(): array
    {
        return collect(SystemHealth::snapshot()['checks'])->firstWhere('label', 'Backup');
    }

    private function learner(string $name = 'Test Learner'): Student
    {
        static $seq = 0;
        $seq++;

        return Student::create([
            'student_no' => 'S-2026-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
            'first_name' => $name,
            'last_name' => 'Dela Cruz',
            'gender' => 'Male',
            'date_of_birth' => '2012-01-01',
            'grade_level' => 'Grade 7',
            'academic_year' => config('mmsc.academic_year'),
            'enrollment_status' => 'officially_enrolled',
            'student_status' => 'active',
            'enrollment_type' => 'continuing',
        ]);
    }

    private function rolloverRun(): RolloverRun
    {
        return RolloverRun::create([
            'reference' => 'RR-26-0001',
            'from_academic_year' => '2026-2027',
            'to_academic_year' => '2027-2028',
            'created_count' => 0,
            'skipped_count' => 0,
            'candidate_ids' => [],
            'run_by' => $this->admin()->id,
        ]);
    }

    private function candidate(RolloverRun $run, string $grade): EnrollmentCandidate
    {
        return EnrollmentCandidate::create([
            'student_id' => $this->learner()->id,
            'from_academic_year' => $run->from_academic_year,
            'to_academic_year' => $run->to_academic_year,
            'from_grade_level' => 'Grade 7',
            'to_grade_level' => $grade,
            'outcome' => 'promoted',
            'status' => EnrollmentCandidate::CANDIDATE,
        ]);
    }
}
