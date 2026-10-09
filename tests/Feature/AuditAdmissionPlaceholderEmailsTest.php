<?php

namespace Tests\Feature;

use App\Models\AdmissionApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditAdmissionPlaceholderEmailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_defaults_to_a_report_and_only_clears_walk_in_google_email_with_apply(): void
    {
        $walkIn = AdmissionApplication::create([
            'google_id' => 'walkin-test',
            'google_email' => 'WALKIN+OLD@MMSC.LOCAL',
            'guardian_email' => 'parent@example.com',
            'is_walk_in' => true,
            'status' => AdmissionApplication::STATUS_DRAFT,
        ]);
        $otherApplication = AdmissionApplication::create([
            'google_id' => 'online-test',
            'google_email' => 'online@mmsc.local',
            'guardian_email' => 'guardian@mmsc.local',
            'status' => AdmissionApplication::STATUS_DRAFT,
        ]);
        $parent = User::create([
            'name' => 'Parent',
            'email' => 'parent@mmsc.local',
            'password' => 'password',
            'role' => 'parent',
            'status' => 'active',
        ]);

        $this->artisan('admission:audit-placeholder-emails')
            ->expectsOutputToContain('Dry run only')
            ->expectsOutputToContain('WALKIN+OLD@MMSC.LOCAL')
            ->assertSuccessful();

        $this->assertSame('WALKIN+OLD@MMSC.LOCAL', $walkIn->fresh()->google_email);

        $this->artisan('admission:audit-placeholder-emails', ['--apply' => true])
            ->expectsOutputToContain('No emails were sent')
            ->assertSuccessful();

        $this->assertNull($walkIn->fresh()->google_email);
        $this->assertSame('online@mmsc.local', $otherApplication->fresh()->google_email);
        $this->assertSame('guardian@mmsc.local', $otherApplication->fresh()->guardian_email);
        $this->assertSame('parent@mmsc.local', $parent->fresh()->email);
    }
}
