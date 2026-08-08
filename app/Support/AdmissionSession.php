<?php

namespace App\Support;

use App\Models\AdmissionApplication;
use Illuminate\Support\Facades\Session;

/**
 * Admission applicants authenticate with Google but are deliberately NOT
 * `users` rows — a portal account is only issued once the Registrar approves
 * and enrolls them. Their identity therefore lives in its own session bag,
 * kept separate from Laravel's `auth` guard so it can never satisfy the
 * role-gated portal middleware.
 */
final class AdmissionSession
{
    private const KEY = 'admission_applicant';

    /**
     * @param  array{google_id: string, email: string, name: ?string, avatar: ?string}  $identity
     */
    public static function put(array $identity): void
    {
        Session::put(self::KEY, $identity);
    }

    /**
     * @return array{google_id: string, email: string, name: ?string, avatar: ?string}|null
     */
    public static function get(): ?array
    {
        return Session::get(self::KEY);
    }

    public static function check(): bool
    {
        return filled(Session::get(self::KEY.'.google_id'));
    }

    public static function googleId(): ?string
    {
        return Session::get(self::KEY.'.google_id');
    }

    public static function email(): ?string
    {
        return Session::get(self::KEY.'.email');
    }

    public static function forget(): void
    {
        Session::forget(self::KEY);
    }

    /**
     * The signed-in applicant's application, if one exists.
     */
    public static function application(): ?AdmissionApplication
    {
        if (! self::check()) {
            return null;
        }

        return AdmissionApplication::with('documents')
            ->where('google_id', self::googleId())
            ->latest('id')
            ->first();
    }
}
