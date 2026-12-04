<?php

namespace Database\Seeders;

use App\Models\AccessRequest;
use App\Models\AuditLog;
use App\Models\Capability;
use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class AdminPortalSeeder extends Seeder
{
    /**
     * @param  Collection<string, User>  $users  Seeded users keyed by email.
     */
    public function run(Collection $users): void
    {
        $capabilities = [
            ['key' => 'view_student_records', 'label' => 'View student records', 'description' => 'Master registry, profile, contact details'],
            ['key' => 'edit_student_records', 'label' => 'Edit student records', 'description' => 'Corrections to name, LRN, address'],
            ['key' => 'verify_admission_documents', 'label' => 'Verify admission documents', 'description' => 'Approve, flag, or reject uploaded scans'],
            ['key' => 'post_grades', 'label' => 'Post grades', 'description' => 'Encode and submit class grades'],
            ['key' => 'collect_payments', 'label' => 'Collect payments', 'description' => 'Record tuition and fee payments'],
            ['key' => 'sign_off_clearance', 'label' => 'Sign off clearance', 'description' => 'Clear a student for their department'],
            ['key' => 'run_year_end_rollover', 'label' => 'Run year-end rollover', 'description' => 'Promote, retain, and open the next S.Y.'],
            ['key' => 'manage_user_accounts', 'label' => 'Manage user accounts', 'description' => 'Create, lock, and reset Registrar/Cashier/Teacher accounts'],
            ['key' => 'configure_fees_discounts', 'label' => 'Configure fees & discounts', 'description' => 'Tuition, misc fees, ESC, vouchers, scholarships'],
            ['key' => 'view_revenue_analytics', 'label' => 'View revenue analytics', 'description' => 'Collections, receivables, and cashier reports'],
        ];

        foreach ($capabilities as $i => $capability) {
            Capability::updateOrCreate(
                ['key' => $capability['key']],
                $capability + ['sort_order' => $i]
            );
        }

        $roles = ['Admin', 'Registrar', 'Principal', 'Teacher', 'Cashier', 'Guidance'];
        $levels = [
            'view_student_records' => ['full', 'full', 'full', 'own', 'view', 'full'],
            'edit_student_records' => ['full', 'full', 'none', 'none', 'none', 'none'],
            'verify_admission_documents' => ['full', 'full', 'view', 'none', 'none', 'none'],
            'post_grades' => ['none', 'view', 'full', 'own', 'none', 'none'],
            'collect_payments' => ['full', 'view', 'view', 'none', 'full', 'none'],
            'sign_off_clearance' => ['full', 'full', 'view', 'own', 'full', 'full'],
            'run_year_end_rollover' => ['full', 'full', 'view', 'none', 'none', 'none'],
            'manage_user_accounts' => ['full', 'none', 'none', 'none', 'none', 'none'],
            'configure_fees_discounts' => ['full', 'view', 'view', 'none', 'view', 'none'],
            'view_revenue_analytics' => ['full', 'view', 'view', 'none', 'own', 'none'],
        ];

        foreach ($levels as $capabilityKey => $roleLevels) {
            foreach ($roles as $i => $role) {
                RolePermission::updateOrCreate(
                    ['role' => $role, 'capability_key' => $capabilityKey],
                    ['level' => $roleLevels[$i]]
                );
            }
        }

        $registrar = $users->get('registrar@mmsc.edu.ph');
        $admin = $users->get('admin@mmsc.edu.ph');
        $teacherSuspended = $users->get('jalcantara@mmsc.edu.ph');

        AccessRequest::query()->delete();
        /*
         * The four fixture access requests are gone with the screen they fed.
         * Nothing in the application ever created one — the queue could only
         * ever show seeded rows, which is a mockup with a table behind it.
         * See the note in CLAUDE.md for what a real one would need.
         */

        AuditLog::query()->delete();
        $history = [
            ['actor' => $admin, 'role' => 'Principal', 'action' => 'Account created', 'subject' => 'Cheryl A. Domingo - Teacher, Grade 7 Bonifacio', 'kind' => 'account', 'severity' => 'success'],
            ['actor' => $registrar, 'role' => 'Registrar', 'action' => 'Role change requested', 'subject' => 'Mark Anthony Sy - add Class Adviser sign-off, Grade 5 Mabini', 'kind' => 'role', 'severity' => 'info'],
            ['actor' => null, 'role' => 'Automated', 'action' => 'Account auto-locked', 'subject' => 'Annalyn P. Reyes - 10 failed sign-in attempts', 'kind' => 'security', 'severity' => 'warning'],
            ['actor' => $admin, 'role' => 'Super Admin', 'action' => 'Permission changed', 'subject' => 'Cashier role - granted Collect Payments (Full access)', 'kind' => 'permission', 'severity' => 'info'],
            ['actor' => $admin, 'role' => 'Super Admin', 'action' => 'Deactivation approved', 'subject' => 'Ronel T. Aquino - resigned 30 Jun 2026', 'kind' => 'account', 'severity' => 'critical'],
            ['actor' => $admin, 'role' => 'Super Admin', 'action' => 'School configuration changed', 'subject' => 'S.Y. 2026-2027 enrollment window updated', 'kind' => 'system', 'severity' => 'info'],
        ];

        foreach ($history as $i => $entry) {
            AuditLog::create([
                'actor_id' => $entry['actor']?->id,
                'actor_name' => $entry['actor']?->name ?? 'System',
                'actor_role' => $entry['role'],
                'action' => $entry['action'],
                'subject' => $entry['subject'],
                'kind' => $entry['kind'],
                'severity' => $entry['severity'],
                'created_at' => now()->subDays(count($history) - $i),
            ]);
        }
    }
}
