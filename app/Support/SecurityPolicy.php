<?php

namespace App\Support;

use App\Http\Controllers\Auth\AuthController;
use App\Models\SecurityPolicySetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * The school's sign-in rules, and where each one actually bites.
 *
 * The Admin portal's Security screen has always *reported* non-compliance —
 * "sensitive roles without two-factor" — but nothing anywhere set the rule it
 * was reporting against. This is that missing half, and it lives in the Super
 * Administrator's portal because it is an IT-owner decision rather than an
 * academic or financial one.
 *
 * **Three of these are enforced and one is not, and the screen says which.**
 *
 * | Setting | Where it bites |
 * |---|---|
 * | Failed-login lockout | {@see AuthController} — the account locks, for real |
 * | Session timeout | folded into `config('session.lifetime')` at boot |
 * | Password rules | every place a password is set or changed |
 * | Two-factor for privileged roles | {@see TwoFactor} — confines the session until enrolled, then challenges |
 *
 * That last row read **reported, not enforced** until a real TOTP challenge
 * was built behind it, and the screen said so in as many words rather than
 * implying a protection the system did not have — a control that is trusted
 * and does nothing is worse than no control at all. It now enforces, and the
 * honesty note came off with the gap it described. The switch here still
 * decides WHETHER the school enforces it; `mmsc.security.privileged_roles`
 * decides who it applies to.
 *
 * Cached and invalidated on write, the same shape {@see SchoolCalendar} and
 * {@see SchoolGovernance} use — these are read on the login path, which runs
 * for every sign-in.
 */
final class SecurityPolicy
{
    private const CACHE_KEY = 'mmsc.security-policy';

    /** @var array<string, mixed>|null */
    private static ?array $memo = null;

    public static function forget(): void
    {
        self::$memo = null;
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * How many failed sign-ins lock an account, or null when the school has set
     * no threshold.
     *
     * Null means no lockout — a school that has not chosen a number has not
     * asked for accounts to be locked, and inventing one would start locking
     * people out of a system nobody configured.
     */
    public static function failedLoginThreshold(): ?int
    {
        $value = self::settings()['failed_login_threshold'];

        return $value ? (int) $value : null;
    }

    public static function sessionTimeoutMinutes(): ?int
    {
        $value = self::settings()['session_timeout_minutes'];

        return $value ? (int) $value : null;
    }

    public static function passwordMinLength(): int
    {
        return (int) (self::settings()['password_min_length'] ?: 8);
    }

    public static function passwordRequiresUpper(): bool
    {
        return (bool) self::settings()['password_requires_upper'];
    }

    public static function passwordRequiresNumber(): bool
    {
        return (bool) self::settings()['password_requires_number'];
    }

    /**
     * Whether the school says privileged roles should hold a second factor.
     *
     * **Reported against, never enforced.** See the class note.
     */
    public static function requiresTwoFactorForPrivileged(): bool
    {
        return (bool) self::settings()['require_2fa_for_privileged'];
    }

    /**
     * Laravel validation rules for a new password, built from the policy.
     *
     * One source, so the set-password screen, the Registrar's own profile page
     * and an administrator's reset cannot drift on what the school requires.
     *
     * @return array<int, mixed>
     */
    public static function passwordRules(): array
    {
        $rules = ['string', 'min:'.self::passwordMinLength()];

        if (self::passwordRequiresUpper()) {
            $rules[] = 'regex:/[A-Z]/';
        }

        if (self::passwordRequiresNumber()) {
            $rules[] = 'regex:/\d/';
        }

        return $rules;
    }

    /** What to tell somebody whose password was refused. */
    public static function passwordHint(): string
    {
        $parts = ['at least '.self::passwordMinLength().' characters'];

        if (self::passwordRequiresUpper()) {
            $parts[] = 'one capital letter';
        }

        if (self::passwordRequiresNumber()) {
            $parts[] = 'one number';
        }

        return 'Use '.implode(', ', $parts).'.';
    }

    /** @return array<string, mixed> */
    public static function all(): array
    {
        return self::settings();
    }

    /* ------------------------------------------------------------------ */

    /** @return array<string, mixed> */
    private static function settings(): array
    {
        return self::$memo ??= Cache::rememberForever(self::CACHE_KEY, fn () => self::build());
    }

    /** @return array<string, mixed> */
    private static function build(): array
    {
        $defaults = [
            /*
             * OFF until the school switches it on, and this default is
             * load-bearing rather than timid.
             *
             * It was `true` for as long as the setting only reported, where it
             * cost nothing. Now that a real challenge stands behind it, the
             * same default would mean a school that has never opened the
             * Security Policy screen is locked out of its own portal by a
             * deploy — every privileged account confined to an enrollment
             * screen nobody warned them about, on the morning of enrollment
             * week. That is the failure the "config is the default, a row is an
             * override" rule exists to prevent everywhere else in this system:
             * a school that has configured nothing behaves exactly as it did
             * before the table existed.
             *
             * Turning it on is one switch, made deliberately, by somebody who
             * can then tell the staff it is coming.
             */
            'require_2fa_for_privileged' => false,
            'failed_login_threshold' => null,
            'session_timeout_minutes' => null,
            'password_min_length' => 8,
            'password_requires_upper' => true,
            'password_requires_number' => true,
        ];

        // Safe before the migration has run, and on any database that predates
        // it — the defaults answer every question either way.
        if (! Schema::hasTable('security_policies')) {
            return $defaults;
        }

        $row = SecurityPolicySetting::query()->first();

        return $row ? array_merge($defaults, $row->only(array_keys($defaults))) : $defaults;
    }
}
