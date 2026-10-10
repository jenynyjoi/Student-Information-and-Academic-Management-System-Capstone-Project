<?php

namespace Tests\Feature;

use App\Models\SchoolRecordRequest;
use App\Models\Student;
use App\Models\StudentWithdrawal;
use App\Models\User;
use App\Support\SchoolCalendar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrarNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SchoolCalendar::forget();
    }

    private function registrar(): User
    {
        return User::create([
            'name' => 'Registrar',
            'email' => 'registrar-notifications@mmsc.edu.ph',
            'password' => 'password',
            'role' => 'registrar',
            'status' => 'Active',
        ]);
    }

    private function inboundRequest(): SchoolRecordRequest
    {
        return SchoolRecordRequest::create([
            'reference' => 'IN-26-0001',
            'direction' => SchoolRecordRequest::INBOUND,
            'learner_name' => 'Maria Santos',
            'school_name' => 'St. Dominic School',
            'documents' => ['sf10'],
            'status' => SchoolRecordRequest::LOGGED,
        ]);
    }

    public function test_the_bell_uses_real_inbound_requests_and_persists_read_state(): void
    {
        $registrar = $this->registrar();
        $request = $this->inboundRequest();

        $this->actingAs($registrar)
            ->getJson('/registrar/notifications')
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('notifications.0.title', 'Inbound record request')
            ->assertJsonPath('notifications.0.detail', 'St. Dominic School requested records for Maria Santos.')
            ->assertJsonPath('notifications.0.unread', true);

        $this->actingAs($registrar)
            ->postJson('/registrar/notifications/read', [
                'notification_key' => 'record-request:'.$request->id,
            ])
            ->assertOk()
            ->assertJsonPath('unread_count', 0)
            ->assertJsonPath('notifications.0.unread', false);

        $this->actingAs($registrar)
            ->getJson('/registrar/notifications')
            ->assertJsonPath('notifications.0.unread', false);
    }

    public function test_registrar_alert_settings_control_which_live_alerts_are_shown(): void
    {
        $registrar = $this->registrar();
        $this->inboundRequest();

        $this->actingAs($registrar)
            ->getJson('/registrar/notifications')
            ->assertOk()
            ->assertJsonCount(1, 'notifications');

        $this->actingAs($registrar)
            ->postJson('/registrar/settings/notifications', [
                'setting_key' => 'registrar_document_request_alerts',
                'enabled' => false,
            ])
            ->assertOk();

        $this->actingAs($registrar)
            ->getJson('/registrar/notifications')
            ->assertOk()
            ->assertJsonCount(0, 'notifications')
            ->assertJsonPath('unread_count', 0);

        $this->actingAs($registrar)
            ->postJson('/registrar/settings/notifications', [
                'setting_key' => 'registrar_document_request_alerts',
                'enabled' => true,
            ])
            ->assertOk();

        $this->actingAs($registrar)
            ->getJson('/registrar/notifications')
            ->assertOk()
            ->assertJsonCount(1, 'notifications');
    }

    public function test_pending_withdrawal_is_an_actionable_live_alert_until_completed(): void
    {
        $registrar = $this->registrar();
        $student = Student::create([
            'student_no' => '2026-00001',
            'lrn' => '137090109281',
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'date_of_birth' => '2013-05-04',
            'gender' => 'Male',
            'grade_level' => 'Grade 8',
            'academic_year' => config('mmsc.academic_year'),
            'enrollment_status' => Student::OFFICIALLY_ENROLLED,
            'student_status' => Student::TRANSFERRED_OUT,
        ]);
        $withdrawal = StudentWithdrawal::create([
            'student_id' => $student->id,
            'effective_date' => now()->toDateString(),
            'reason' => 'transferred',
            'status' => StudentWithdrawal::PENDING,
            'submitted_at' => now()->subDays(4),
        ]);

        $this->actingAs($registrar)
            ->getJson('/registrar/notifications')
            ->assertOk()
            ->assertJsonPath('notifications.0.title', 'Withdrawal clearance pending')
            ->assertJsonPath('notifications.0.detail', 'Dela Cruz, Juan — Accounting sign-off pending 4 days.');

        $withdrawal->forceFill(['status' => StudentWithdrawal::COMPLETED])->save();

        $this->actingAs($registrar)
            ->getJson('/registrar/notifications')
            ->assertOk()
            ->assertJsonCount(0, 'notifications');
    }

    public function test_mark_all_read_only_marks_current_feed_items(): void
    {
        $registrar = $this->registrar();
        $this->inboundRequest();

        $this->actingAs($registrar)
            ->postJson('/registrar/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('unread_count', 0)
            ->assertJsonPath('notifications.0.unread', false);
    }

    public function test_non_registrar_cannot_read_or_change_the_notification_feed(): void
    {
        $student = User::create([
            'name' => 'Student',
            'email' => 'student-notifications@mmsc.edu.ph',
            'password' => 'password',
            'role' => 'student',
            'status' => 'Active',
        ]);

        $this->actingAs($student)->getJson('/registrar/notifications')->assertForbidden();
        $this->actingAs($student)->postJson('/registrar/notifications/read-all')->assertForbidden();
    }
}
