<?php

namespace App\Support;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * Two-factor authentication for the roles that hold the school's data.
 *
 * **THIS IS THE ONE CONTROL THE SYSTEM USED TO REPORT AND NOT ENFORCE.** The
 * Super Administrator's Security Policy screen has always carried a
 * "Two-factor for privileged roles" row, and it has always been marked
 * `enforced => false` with a line saying, in as many words, that this system
 * had no second-factor challenge behind it. A control that is trusted and does
 * nothing is worse than no control at all, so the screen said so rather than
 * implying otherwise. That row is now genuinely enforced, and the honesty note
 * came off with it.
 *
 * **TOTP, and nothing that phones home.** RFC 6238 codes from whatever
 * authenticator the staff member already has. No SMS (a school cannot carry the
 * cost, and SIM-swap makes it the weakest of the options), and no third-party
 * verification service — the same reasoning that kept geo-blocking and Cashier
 * IP-restriction out of the Super Admin portal. The secret never leaves the
 * database, and verification is arithmetic against the clock.
 *
 * **Two policy questions, kept apart.** Whether the school enforces a second
 * factor at all is the Super Administrator's switch
 * (`SecurityPolicy::requiresTwoFactorForPrivileged()`); *who* it applies to is
 * `mmsc.security.privileged_roles`. A librarian issuing books is not the
 * Cashier, and imposing a second factor on somebody with nothing sensitive to
 * protect is the control everybody learns to work around.
 *
 * **Enrolling is not the same as being challenged.** Anyone may hold a second
 * factor voluntarily; `required()` only decides whose session is *confined*
 * until they do.
 */
class TwoFactor
{
    /**
     * How long an enrollment secret sits in `two_factor_secret` unconfirmed.
     *
     * A secret written but never confirmed is not a second factor — it is an
     * abandoned setup screen. It is replaced on the next visit rather than
     * resumed, so a secret glimpsed over somebody's shoulder and never used
     * cannot be produced weeks later.
     */
    public const ENROLLMENT_GRACE_MINUTES = 30;

    /* ---------------- who it applies to ---------------- */

    /** Roles confined to enrollment once the school switches enforcement on. */
    public static function requiredRoles(): array
    {
        return array_values(array_diff(
            (array) config('mmsc.security.two_factor_roles.required', []),
            self::neverRequiredRoles(),
        ));
    }

    /** Roles that may enrol and are never compelled to. */
    public static function optionalRoles(): array
    {
        return (array) config('mmsc.security.two_factor_roles.optional', []);
    }

    /**
     * Roles that CANNOT be compelled, whatever the required list says.
     *
     * Family accounts. A learner is a child and a guardian may share one phone
     * between several of them, may not own a smartphone, and has no office to
     * walk into when they are locked out at 9pm on the night a report card is
     * published. Compelling a second factor there protects nothing the school
     * holds — its records live behind staff accounts — and locks families out
     * of their own child's information.
     *
     * @return array<int, string>
     */
    public static function neverRequiredRoles(): array
    {
        return (array) config('mmsc.security.two_factor_roles.never_required', []);
    }

    /** `required` | `optional` — what this role's tier is called on screen. */
    public static function tierFor(?User $user): string
    {
        return self::isRequiredRole($user) ? 'required' : 'optional';
    }

    public static function isRequiredRole(?User $user): bool
    {
        return $user !== null && in_array((string) $user->role, self::requiredRoles(), true);
    }

    /**
     * Is this account required to hold a second factor?
     *
     * Three things have to be true: the school has switched enforcement on,
     * this role is on the required list, and it is **not** on the
     * never-required one. With the switch off the policy is recorded and
     * reported against exactly as it was before — which is what lets a school
     * turn it on when they are ready rather than being locked out of their own
     * portal by a deploy.
     *
     * The never-required check is deliberately applied here rather than trusted
     * to the config lists being disjoint. Somebody widening the required list
     * by hand — or a future migration seeding it — must not be able to lock a
     * family out of their child's record, so the rule lives where it cannot be
     * edited past. Same shape as the Administrator never being grantable
     * grades, promotion or rollover: a statement about the nature of the work,
     * not a default.
     */
    public static function required(?User $user): bool
    {
        if ($user === null || in_array((string) $user->role, self::neverRequiredRoles(), true)) {
            return false;
        }

        return SecurityPolicy::requiresTwoFactorForPrivileged() && self::isRequiredRole($user);
    }

    /** Whether this account actually holds a confirmed second factor. */
    public static function enrolled(?User $user): bool
    {
        return $user !== null && $user->two_factor_confirmed_at !== null;
    }

    /* ---------------- enrollment ---------------- */

    /** A fresh base32 secret for an authenticator app. */
    public static function generateSecret(): string
    {
        return (new Google2FA)->generateSecretKey(32);
    }

    /**
     * The `otpauth://` URI an authenticator app scans.
     *
     * The label carries the account address so a staff member holding logins
     * for two schools can tell the entries apart — an authenticator listing two
     * identical "MMSC Portal" rows is one somebody reads the wrong code from.
     */
    public static function otpauthUri(User $user, string $secret): string
    {
        return (new Google2FA)->getQRCodeUrl(
            (string) config('mmsc.security.two_factor.issuer', 'MMSC Portal'),
            (string) $user->email,
            $secret,
        );
    }

    /**
     * The QR as an inline SVG.
     *
     * Inline rather than an image URL for the same reason the reset email
     * inlines its logo: a QR served from a URL is a second request that can
     * fail, be cached, or be logged somewhere with the secret in it.
     */
    public static function qrSvg(string $uri, int $size = 200): string
    {
        $writer = new Writer(new ImageRenderer(
            new RendererStyle($size, 0),
            new SvgImageBackEnd,
        ));

        return $writer->writeString($uri);
    }

    /**
     * The secret formatted for typing in by hand.
     *
     * Every authenticator accepts a manual key, and some staff will be on a
     * desktop with no camera. Four-character groups because that is how a
     * person reads a long string off a screen without losing their place.
     */
    public static function manualKey(string $secret): string
    {
        return trim(chunk_split($secret, 4, ' '));
    }

    /* ---------------- verification ---------------- */

    /**
     * Check a code from the authenticator.
     *
     * The window comes from config rather than being fixed here: it is the one
     * number that trades a phone with a drifting clock against how long a
     * shoulder-surfed code stays usable, and that is a school's call.
     */
    public static function verify(string $secret, string $code): bool
    {
        $code = preg_replace('/\D/', '', $code) ?? '';

        if (strlen($code) !== 6) {
            return false;
        }

        try {
            return (bool) (new Google2FA)->verifyKey(
                $secret,
                $code,
                (int) config('mmsc.security.two_factor.window', 1),
            );
        } catch (\Throwable) {
            // A malformed stored secret must read as "does not match" rather
            // than throwing a 500 at somebody trying to sign in.
            return false;
        }
    }

    /* ---------------- recovery codes ---------------- */

    /**
     * Single-use codes for a lost or wiped phone.
     *
     * Without these, losing a phone means an Administrator has to turn the
     * second factor off for that account — which is a support path an attacker
     * can social-engineer, and a worse one than a code the staff member already
     * holds.
     *
     * @return array<int, string>
     */
    public static function generateRecoveryCodes(): array
    {
        $count = (int) config('mmsc.security.two_factor.recovery_code_count', 8);

        return collect(range(1, max(1, $count)))
            ->map(fn () => Str::upper(Str::random(5).'-'.Str::random(5)))
            ->all();
    }

    /**
     * Spend a recovery code.
     *
     * **Spent, not merely checked** — the code is removed from the account
     * before the session is granted, so a code read off a printed sheet by
     * somebody else cannot be used a second time. Returns false when it does
     * not match, leaving the list untouched.
     */
    public static function consumeRecoveryCode(User $user, string $input): bool
    {
        $input = Str::upper(trim($input));
        $codes = (array) ($user->two_factor_recovery_codes ?? []);

        $index = array_search($input, array_map(fn ($c) => Str::upper((string) $c), $codes), true);

        if ($index === false) {
            return false;
        }

        unset($codes[$index]);

        $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

        return true;
    }
}
