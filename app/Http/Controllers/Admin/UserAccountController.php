<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\GradeLevelSetting;
use App\Models\Student;
use App\Models\User;
use App\Support\AdminPortalPresenter;
use App\Support\AdminScope;
use App\Support\AdminSystemNotifier;
use App\Support\PortalNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Accounts — who can sign in, and in what state.
 *
 * **ADMIN DOES NOT CREATE STUDENT OR PARENT ACCOUNTS**, and there is no
 * endpoint here that does. A family account exists because a *learner record*
 * exists: the Registrar enrols or imports the child, `AdmissionEnroller` or the
 * importer creates and links the account, and the invitation carries the
 * credentials. Letting Admin type a student account into being would create a
 * login attached to no learner — a person in the system that no register, no
 * roster and no clearance matrix knows about.
 *
 * So for a family account Admin handles the *exception*: resend the invitation,
 * unlock, suspend, restore. {@see store()} refuses a family role outright.
 *
 * Staff accounts are different and are created here — a Registrar or a Cashier
 * has no learner record to follow from.
 */
class UserAccountController extends Controller
{
    /** Roles whose accounts follow a learner record and are never typed in here. */
    private const FAMILY_ROLES = ['student', 'parent'];

    /**
     * Create a staff account.
     *
     * The account is created **Pending Activation** with a temporary password
     * and `must_change_password`, exactly as an enrolled family's account is:
     * a credential that travels through an inbox in plain text is a delivery
     * mechanism, not a password, and the session it buys is confined to
     * `/set-password` until the holder chooses their own.
     */
    public function store(Request $request): JsonResponse
    {
        /*
         * The roles this viewer may actually create. An Administrator cannot
         * create another Administrator — only a Super Administrator does — and
         * NOBODY creates a Super Administrator from this form, not even
         * another Super Administrator. See AdminScope::creatableRoles().
         */
        $roles = collect(AdminPortalPresenter::staffRoleOptions($request->user()))->pluck('key')->all();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in($roles)],
            'staff_title' => ['required', 'string', 'max:120'],
            'department' => ['nullable', 'string', 'max:160'],

            /*
             * Which grades a teacher takes. Recorded so the Registrar's adviser
             * picker can put the appropriate people first — a Grade 1 teacher
             * and a Senior High one were previously indistinguishable in an
             * alphabetical list of twelve names.
             *
             * Optional, and an empty value means 'not recorded': a teacher
             * with nothing set stays offered for every grade rather than
             * disappearing from the picker.
             */
            'teaching_grade_levels' => ['nullable', 'array'],
            'teaching_grade_levels.*' => [Rule::in(GradeLevelSetting::allGrades())],
        ], [
            'role.in' => 'That role cannot be created here. Student and parent accounts follow the learner record — '
                .'enrol or import the learner in the Registrar portal and the invitation is issued automatically. '
                .'Administrator accounts are the Super Administrator\'s to create.',
        ]);

        // Belt and braces on both boundaries the rule above encodes. These
        // are the two the class exists to hold, so neither depends on a
        // validation list somebody could widen.
        if (in_array($data['role'], self::FAMILY_ROLES, true)) {
            throw ValidationException::withMessages([
                'role' => 'A student or parent account follows a learner record and cannot be created here.',
            ]);
        }

        if ($data['role'] === 'super_admin') {
            throw new NotFoundHttpException;
        }

        if (! AdminScope::canManageRole($request->user(), $data['role'])) {
            throw new NotFoundHttpException;
        }

        $temporary = self::temporaryPassword();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'staff_title' => $data['staff_title'],
            'department' => ($data['department'] ?? null) ?: null,
            // Only meaningful for a teacher; stored for whoever it was given
            // for, and left null when nothing was chosen.
            'teaching_grade_levels' => filled($data['teaching_grade_levels'] ?? null)
                ? array_values($data['teaching_grade_levels'])
                : null,
            'status' => 'Pending Activation',
            'password' => Hash::make($temporary),
            'must_change_password' => true,
        ]);

        // The activation email. Best-effort, like every other notice in this
        // system: the account is already created, so an unreachable mail host
        // must not roll that back — it reports failure and the administrator
        // hands the credential over instead.
        $invitation = PortalNotifier::staffAccountCreated($user, $temporary, $request->user()->name);

        AuditLog::record(
            'Staff account created — '.$user->staff_title.($user->department ? ', '.$user->department : '')
                .($invitation['delivered'] ? ' · activation email sent' : ' · activation email NOT sent ('.$invitation['error'].')'),
            $user->name.' · '.$user->email,
            'account',
            'warning',
        );

        return $this->fresh(
            $invitation['delivered']
                ? $user->name.' created and the activation email has been sent to '.$user->email.'.'
                : $user->name.' created, but the activation email could not be sent. Give them the temporary password below.',
            [
                'temporary_password' => $temporary,
                'delivered' => $invitation['delivered'],
                'account' => AdminPortalPresenter::account($user, $request->user()),
            ],
        );
    }

    /**
     * Create a Super Administrator — its own act, deliberately not a role in
     * the staff form.
     *
     * **The highest privilege in the system is never one more option in a
     * dropdown.** That is how it gets handed out by accident: somebody picking
     * the wrong line while creating a librarian, and nobody noticing until the
     * account is used. So it has its own endpoint, its own screen, a written
     * reason, and an explicit acknowledgement — and only a Super Administrator
     * can reach any of it.
     *
     * There is no account above this one to undo it, which is exactly why the
     * act is recorded at warning level with the reason attached.
     */
    public function storeSuperAdministrator(Request $request): JsonResponse
    {
        // Answered as though the endpoint did not exist. An Administrator
        // probing for it learns nothing.
        if (! AdminScope::isSuper($request->user())) {
            throw new NotFoundHttpException;
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
            'acknowledged' => ['accepted'],
        ], [
            'reason.required' => 'Say why this account is needed — it goes on the record against your name.',
            'reason.min' => 'Give a real reason. This is the one account nothing in the system can overrule.',
            'acknowledged.accepted' => 'Confirm you understand what this account can do.',
        ]);

        $temporary = self::temporaryPassword();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => 'super_admin',
            'staff_title' => 'Super Administrator',
            'status' => 'Pending Activation',
            'password' => Hash::make($temporary),
            'must_change_password' => true,
        ]);

        $invitation = PortalNotifier::staffAccountCreated($user, $temporary, $request->user()->name);

        AuditLog::record(
            'SUPER ADMINISTRATOR account created — '.$data['reason']
                .($invitation['delivered'] ? ' · activation email sent' : ' · activation email NOT sent'),
            $user->name.' · '.$user->email,
            'account',
            'warning',
        );

        return $this->fresh(
            $invitation['delivered']
                ? $user->name.' created as a Super Administrator. The activation email has been sent to '.$user->email.'.'
                : $user->name.' created as a Super Administrator, but the email could not be sent. Hand them the temporary password below.',
            [
                'temporary_password' => $temporary,
                'delivered' => $invitation['delivered'],
                'account' => AdminPortalPresenter::account($user, $request->user()),
            ],
        );
    }

    /**
     * Activate, lock, suspend or restore.
     *
     * An administrator cannot change their own status — locking yourself out of
     * the only portal that can unlock you is a state nobody can leave.
     */
    public function updateStatus(Request $request, User $user): JsonResponse
    {
        /*
         * Your own account first, and as a 422 rather than a 404: you plainly
         * know it exists, and 'there would be nobody left to change it back' is
         * more use than a blank refusal.
         */
        if ($user->id === $request->user()->id) {
            throw ValidationException::withMessages([
                'status' => 'You cannot change your own account status — there would be nobody left to change it back.',
            ]);
        }

        /*
         * Then the hierarchy, enforced here and not in the view. An
         * Administrator asking after the Super Administrator is answered as
         * though the account were not there — a 'you may not touch that' names
         * a target worth attacking.
         */
        AdminScope::assertCanSee($request->user(), $user);

        if (! AdminScope::canManageAccount($request->user(), $user)) {
            throw new NotFoundHttpException;
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(['Active', 'Locked', 'Suspended'])],
        ]);

        if ($user->status === $data['status']) {
            throw ValidationException::withMessages(['status' => 'That is already the status.']);
        }

        $was = $user->status;
        $user->update(['status' => $data['status']]);

        AuditLog::record(
            'Account '.Str::lower($was).' → '.Str::lower($data['status']),
            $user->name.' · '.($user->staff_title ?: $user->role),
            'account',
            $data['status'] === 'Active' ? 'info' : 'warning',
        );

        return $this->fresh($user->name.' is now '.strtolower($data['status']).'.');
    }

    /**
     * Send a fresh invitation to an account nobody has activated.
     *
     * **This is the family-account path**, and it replaces the mockup's "New
     * Student Account" button. The account already exists because the learner
     * does; what has gone wrong is that nobody accepted the invitation. So a
     * *new* credential is issued — the previous one was never used and must not
     * be reusable — and the same mailable the enroller uses carries it.
     */
    public function resendInvitation(Request $request, User $user): JsonResponse
    {
        /*
         * Enforced here, not in the view. An Administrator asking after the
         * Super Administrator is answered as though the account did not exist —
         * a 'you may not touch that' names a target worth attacking.
         */
        AdminScope::assertCanSee($request->user(), $user);

        if (! AdminScope::canManageAccount($request->user(), $user)) {
            throw new NotFoundHttpException;
        }

        if ($user->status === 'Suspended') {
            throw ValidationException::withMessages([
                'invitation' => 'Restore the account before inviting them back into it.',
            ]);
        }

        $temporary = self::temporaryPassword();

        $user->forceFill([
            'password' => Hash::make($temporary),
            'must_change_password' => true,
            'status' => $user->status === 'Locked' ? 'Active' : $user->status,
        ])->save();

        // Best-effort, like every other notice in this system: the credential
        // is on screen for the administrator regardless, so a dead SMTP host
        // does not leave them with nothing to hand over.
        $delivered = self::mailInvitation($user, $temporary);

        AuditLog::record(
            'Invitation re-sent'.($delivered ? '' : ' (email could not be delivered — credential shown to the administrator)'),
            $user->name.' · '.$user->email,
            'account',
            'warning',
        );

        return $this->fresh(
            $delivered
                ? 'Invitation sent to '.$user->email.'.'
                : 'Could not send the email. Give them the temporary password below instead.',
            ['temporary_password' => $temporary, 'delivered' => $delivered],
        );
    }

    /** Issue a new temporary password for somebody who cannot get in. */
    public function resetPassword(Request $request, User $user): JsonResponse
    {
        /*
         * Enforced here, not in the view. An Administrator asking after the
         * Super Administrator is answered as though the account did not exist —
         * a 'you may not touch that' names a target worth attacking.
         */
        AdminScope::assertCanSee($request->user(), $user);

        if (! AdminScope::canManageAccount($request->user(), $user)) {
            throw new NotFoundHttpException;
        }

        $temporary = self::temporaryPassword();

        $user->forceFill([
            'password' => Hash::make($temporary),
            'must_change_password' => true,
        ])->save();

        $reset = PortalNotifier::accountPasswordReset($user, $temporary, $request->user()->name);

        AuditLog::record(
            'Password reset by an administrator'.($reset['delivered'] ? ' · email sent' : ' · email NOT sent ('.$reset['error'].')'),
            $user->name.' · '.$user->email,
            'account',
            'warning',
        );

        AdminSystemNotifier::send(
            'Account password reset',
            'An administrator issued a temporary password for an account.',
            [
                'Account name' => $user->name,
                'Account email' => $user->email,
                'Reset by' => $request->user()->name,
                'Temporary password email delivered' => $reset['delivered'] ? 'Yes' : 'No',
                'Occurred at' => now()->toDateTimeString(),
            ],
        );

        return $this->fresh(
            $reset['delivered']
                ? 'Password reset. A temporary password has been emailed to '.$user->email.'.'
                : 'Password reset, but the email could not be sent. Give them the temporary password below.',
            ['temporary_password' => $temporary, 'delivered' => $reset['delivered']],
        );
    }

    /* ------------------------------------------------------------------ */

    /**
     * Drawn from an alphabet without `O/0/I/l/1` — the characters somebody
     * reliably mistypes reading one off a screen. Same reason the enrollment
     * credentials avoid them.
     */
    private static function temporaryPassword(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        $random = '';

        for ($i = 0; $i < 6; $i++) {
            $random .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return 'MMSC-'.$random;
    }

    private static function mailInvitation(User $user, string $temporary): bool
    {
        // A family account belongs to a learner, so the portal notifier — which
        // knows how to address a guardian and a learner together — is the right
        // sender. A staff account has no learner, and the administrator hands
        // the credential over directly.
        $student = Student::query()
            ->where('user_id', $user->id)
            ->orWhere('parent_user_id', $user->id)
            ->first();

        // No learner behind this account, so it is a staff one — the
        // invitation addresses the person directly instead of a guardian.
        if ($student === null) {
            return PortalNotifier::staffAccountCreated($user, $temporary)['delivered'];
        }

        try {
            PortalNotifier::accountsActivated($student, [[
                'portal' => $student->parent_user_id === $user->id ? 'parent' : 'student',
                'username' => $user->email,
                'password' => $temporary,
            ]]);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /** @param  array<string, mixed>  $extra */
    private function fresh(string $message, array $extra = []): JsonResponse
    {
        return response()->json(array_merge([
            'ok' => true,
            'message' => $message,
            'accounts' => AdminPortalPresenter::accounts(),
            'security' => AdminPortalPresenter::security(),
        ], $extra));
    }
}
