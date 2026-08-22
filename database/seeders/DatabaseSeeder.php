<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $accounts = [
            ['name' => 'Juan Dela Cruz', 'email' => 'student@mmsc.edu.ph', 'role' => 'student', 'staff_title' => 'Student'],
            ['name' => 'Maria Dela Cruz', 'email' => 'parent@gmail.com', 'role' => 'parent', 'staff_title' => 'Parent'],
            ['name' => 'Ana Reyes', 'email' => 'registrar@mmsc.edu.ph', 'role' => 'registrar', 'department' => 'Registrar\'s Office', 'staff_title' => 'Registrar', 'mfa_enabled' => true],
            ['name' => 'Ramon Santos', 'email' => 'admin@mmsc.edu.ph', 'role' => 'admin', 'department' => 'School Director', 'staff_title' => 'Admin', 'mfa_enabled' => true],
            ['name' => 'Sys Admin', 'email' => 'superadmin@mmsc.edu.ph', 'role' => 'super_admin', 'department' => 'IT/Infra', 'staff_title' => 'Super Admin', 'mfa_enabled' => true],
            ['name' => 'Grace Lim', 'email' => 'adviser@mmsc.edu.ph', 'role' => 'adviser', 'department' => 'Grade 10 - Faith', 'staff_title' => 'Teacher'],
            ['name' => 'Carlos Mendoza', 'email' => 'accounting@mmsc.edu.ph', 'role' => 'accounting', 'department' => 'Cashier', 'staff_title' => 'Cashier', 'mfa_enabled' => true],
            ['name' => 'Liza Torres', 'email' => 'canteen@mmsc.edu.ph', 'role' => 'canteen', 'department' => 'Canteen', 'staff_title' => 'Canteen'],
            ['name' => 'Ben Aquino', 'email' => 'guidance@mmsc.edu.ph', 'role' => 'guidance', 'department' => 'Guidance Office', 'staff_title' => 'Guidance'],
            ['name' => 'Nora Cruz', 'email' => 'library@mmsc.edu.ph', 'role' => 'library', 'department' => 'Library', 'staff_title' => 'Librarian'],
            ['name' => 'Lorna Villanueva', 'email' => 'principal@mmsc.edu.ph', 'role' => 'school_head', 'department' => 'Basic Education Office', 'staff_title' => 'Principal', 'mfa_enabled' => true],

            // Staff with no portal login of their own, but who still appear in the Admin
            // Portal's account roster and permission matrix.
            ['name' => 'Mark Anthony Sy', 'email' => 'msy@mmsc.edu.ph', 'role' => null, 'department' => 'Grade 5 - Mabini', 'staff_title' => 'Teacher'],
            // The Admin Portal's roster needs one Locked row to demonstrate that
            // state, and the matching "auto-locked after failed attempts" access
            // request. It sits on a teacher who has no portal login of their own,
            // so the demo costs nobody their sign-in — parking it on a real role
            // account locks a portal a developer needs.
            ['name' => 'Jenny Alcantara', 'email' => 'jalcantara@mmsc.edu.ph', 'role' => null, 'department' => 'Grade 9 - Rizal', 'staff_title' => 'Teacher', 'mfa_enabled' => true, 'status' => 'Locked'],
            ['name' => 'Ernesto Lim', 'email' => 'elim@mmsc.edu.ph', 'role' => null, 'department' => 'Property & Facilities', 'staff_title' => 'Property Custodian'],
        ];

        $users = collect($accounts)->mapWithKeys(function (array $account) {
            $user = User::updateOrCreate(
                ['email' => $account['email']],
                $account + ['status' => 'Active', 'password' => Hash::make('password'), 'email_verified_at' => now()]
            );

            return [$account['email'] => $user];
        });

        $this->call(AdminPortalSeeder::class, false, ['users' => $users]);

        // Puts the school year the system is already running on into Settings,
        // so that screen opens on real state. Seeds nothing else — see the
        // seeder's own note on why windows and requirements stay empty.
        $this->call(SchoolSettingsSeeder::class);
    }
}
