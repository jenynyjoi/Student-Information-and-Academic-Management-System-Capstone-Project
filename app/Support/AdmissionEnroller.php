<?php

namespace App\Support;

use App\Models\AdmissionApplication;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Issues the portal accounts an applicant earns at Officially Enrolled.
 *
 * Which accounts are owed is school policy, not a hard rule — Elementary is run
 * through the parent, JHS/SHS learners get their own login — so it comes from
 * `config('mmsc.admission.portal_accounts')` and can be edited by staff
 * afterwards from the Admin Portal.
 *
 * The applicant never creates an account: credentials are generated here and
 * emailed to the address on the admission application.
 */
final class AdmissionEnroller
{
    /**
     * @return array<int, array{portal: string, email: string, password: string}>
     *                                                                            The freshly created accounts, with their one-time passwords. Only
     *                                                                            returned here — the hash is all that is stored. Empty while
     *                                                                            `portal_access_enabled` is off; see {@see accountStatus()}.
     */
    public static function issuePortalAccounts(AdmissionApplication $application): array
    {
        $issued = [];

        foreach (self::accountTypesFor($application) as $type) {
            $account = match ($type) {
                'student' => self::issueStudent($application),
                'parent' => self::issueParent($application),
                default => null,
            };

            if ($account !== null) {
                $issued[] = $account;
            }
        }

        // Accounts are created either way — only the credentials wait.
        return self::accessEnabled() ? $issued : [];
    }

    /**
     * The school's default for this grade band, overridden by whatever the
     * family chose on the tracking portal.
     *
     * A JHS/SHS learner normally gets their own login, but the family may
     * decline it; an Elementary family may ask for one. The Parent Portal is
     * never optional and so is never removed here.
     *
     * @return array<int, string>
     */
    public static function accountTypesFor(AdmissionApplication $application): array
    {
        $types = $application->portalAccountTypes();

        if ($application->student_portal_opt_in === null) {
            return $types;
        }

        return $application->student_portal_opt_in
            ? array_values(array_unique([...$types, 'student']))
            : array_values(array_diff($types, ['student']));
    }

    public static function accessEnabled(): bool
    {
        return (bool) config('mmsc.admission.portal_access_enabled', false);
    }

    /**
     * A held-back account is created but cannot sign in — AuthController
     * rejects "Pending Activation" — so an enrolled family never lands in a
     * portal that is still showing fixture data.
     */
    private static function accountStatus(): string
    {
        return self::accessEnabled() ? 'Active' : 'Pending Activation';
    }

    /**
     * @return array{portal: string, email: string, password: string}|null
     */
    private static function issueStudent(AdmissionApplication $application): ?array
    {
        if ($application->student_user_id !== null) {
            return null;
        }

        // The Google address on the application usually belongs to the parent —
        // for Elementary it always does — so the learner gets a school address
        // rather than inheriting a login the parent already uses.
        $email = self::uniqueEmail(self::studentEmail($application));

        $password = self::password();

        $user = User::create([
            'name' => $application->full_name,
            'email' => $email,
            'password' => $password,
            'role' => 'student',
            'status' => self::accountStatus(),
        ]);

        $application->forceFill(['student_user_id' => $user->id])->save();

        return ['portal' => 'student', 'email' => $email, 'password' => $password];
    }

    /**
     * @return array{portal: string, email: string, password: string}|null
     */
    private static function issueParent(AdmissionApplication $application): ?array
    {
        if ($application->parent_user_id !== null) {
            return null;
        }

        $email = $application->guardian_email ?: $application->google_email;

        if (blank($email)) {
            return null;
        }

        // A guardian with another child already at MMSC keeps their existing
        // login — one parent, one account, both children under it.
        $existing = User::where('email', $email)->first();

        if ($existing) {
            $application->forceFill(['parent_user_id' => $existing->id])->save();

            return null;
        }

        $password = self::password();

        $user = User::create([
            'name' => $application->guardian_name ?: ($application->google_name ?: 'Parent / Guardian'),
            'email' => $email,
            'password' => $password,
            'role' => 'parent',
            'status' => self::accountStatus(),
        ]);

        $application->forceFill(['parent_user_id' => $user->id])->save();

        return ['portal' => 'parent', 'email' => $email, 'password' => $password];
    }

    private static function studentEmail(AdmissionApplication $application): string
    {
        $domain = config('mmsc.admission.student_email_domain', 'student.mmsc.edu.ph');

        $handle = Str::of($application->first_name.' '.$application->last_name)
            ->trim()
            ->lower()
            ->ascii()
            ->replaceMatches('/[^a-z0-9]+/', '.')
            ->trim('.')
            ->value();

        return ($handle ?: 'learner').'@'.$domain;
    }

    /** Suffix the local part until the address is free (juan.cruz2@…). */
    private static function uniqueEmail(string $email): string
    {
        if (! User::where('email', $email)->exists()) {
            return $email;
        }

        [$local, $domain] = explode('@', $email, 2);

        $n = 2;
        while (User::where('email', "{$local}{$n}@{$domain}")->exists()) {
            $n++;
        }

        return "{$local}{$n}@{$domain}";
    }

    /**
     * A readable one-time password: the applicant types it once from an email,
     * then changes it. Mixed case + digits so it satisfies the reset form's own
     * strength rules if they choose to keep the pattern.
     */
    private static function password(): string
    {
        return 'MMSC'.Str::upper(Str::random(4)).random_int(1000, 9999);
    }
}
