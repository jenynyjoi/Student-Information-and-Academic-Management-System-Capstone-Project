<?php

namespace App\Support;

use App\Http\Controllers\Admin\UserAccountController;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Who may see and manage whom inside the Administrator portal.
 *
 * **THE SUPER ADMINISTRATOR SITS ABOVE THE ADMINISTRATOR, AND THE ADMINISTRATOR
 * CANNOT REACH IT.** An Administrator who could suspend the Super
 * Administrator, or quietly grant themselves the Super Administrator's
 * permissions, would make the hierarchy decorative — the account that exists to
 * hold the line would be removable by the account it holds the line against.
 *
 * So the rule is not a hidden button. Every list is filtered here, every
 * targeted action is checked here, and a refusal is a **404 rather than a
 * 403**: telling an Administrator "you may not modify that account" confirms
 * the account exists and names a target worth attacking. As far as an
 * Administrator's portal is concerned, the Super Administrator is not there.
 *
 * The second rule follows from the same hierarchy: **only a Super
 * Administrator creates, disables or re-permissions an Administrator.** An
 * Administrator manages ordinary school personnel — that is the scope DepEd's
 * own access model describes, where access is granted by area of
 * responsibility, and what the Data Privacy Act's controlled-access requirement
 * assumes.
 *
 * What an Administrator keeps: every other staff account, the family accounts,
 * the operational permission rows, school configuration, and the audit trail.
 *
 * **The audit trail is deliberately NOT filtered.** An Administrator still sees
 * every entry, including the Super Administrator's. Hiding an actor from the
 * log would defeat the one record that exists to be read after the fact, and
 * accountability that only runs downwards is not accountability. Concealment
 * here is about *management*, not about the history of what was done.
 */
final class AdminScope
{
    /** Roles an Administrator can neither see nor act on. */
    public const PROTECTED_ROLES = ['super_admin'];

    /**
     * Roles only a Super Administrator may create, disable, or re-permission.
     *
     * `admin` is here because of the hierarchy: the Super Administrator manages
     * Administrators. An Administrator can still *see* their colleagues — an
     * account list that omitted them would simply be wrong — but cannot create
     * one, suspend one, or change what the role may do.
     */
    public const SUPER_ONLY_ROLES = ['admin', 'super_admin'];

    public static function isSuper(?User $viewer): bool
    {
        return $viewer?->role === 'super_admin';
    }

    /**
     * Whether this viewer may see accounts and permission rows for a role at
     * all.
     */
    public static function canSeeRole(?User $viewer, ?string $role): bool
    {
        if (self::isSuper($viewer)) {
            return true;
        }

        return ! in_array((string) $role, self::PROTECTED_ROLES, true);
    }

    /** Whether this viewer may change accounts or permissions for a role. */
    public static function canManageRole(?User $viewer, ?string $role): bool
    {
        if (self::isSuper($viewer)) {
            return true;
        }

        return ! in_array((string) $role, self::SUPER_ONLY_ROLES, true);
    }

    /**
     * Whether this viewer may act on this specific account.
     *
     * Nobody manages their own account from this screen — status changes and
     * password resets are for other people, and an administrator locking
     * themselves out is a state nobody can leave.
     */
    public static function canManageAccount(?User $viewer, User $target): bool
    {
        if ($viewer !== null && $viewer->id === $target->id) {
            return false;
        }

        return self::canManageRole($viewer, $target->role);
    }

    /**
     * Refuse, as though the account were not there.
     *
     * 404 and not 403 on purpose: a "you may not touch that" tells an
     * Administrator exactly which account is worth going after, and confirms a
     * Super Administrator exists. The same reasoning
     * {@see AdviserPortalPresenter::owns()} and
     * {@see SchoolHeadScope} already follow for learners.
     */
    public static function assertCanSee(?User $viewer, User $target): void
    {
        if (! self::canSeeRole($viewer, $target->role)) {
            throw new NotFoundHttpException;
        }
    }

    /**
     * The roles this viewer may pick when creating an ordinary staff account.
     *
     * **The Super Administrator is never in this list, for anybody** — not even
     * for another Super Administrator. Making the highest privilege in the
     * system one more option in a dropdown is how it gets handed out by
     * accident; creating one is its own deliberate act with its own
     * confirmation. See {@see UserAccountController}.
     *
     * @param  array<int, array<string, string>>  $portalRoles
     * @return array<int, array<string, string>>
     */
    public static function creatableRoles(?User $viewer, array $portalRoles): array
    {
        $excluded = ['student', 'parent', 'super_admin'];

        if (! self::isSuper($viewer)) {
            // Only a Super Administrator creates an Administrator.
            $excluded[] = 'admin';
        }

        return collect($portalRoles)
            ->reject(fn (array $r) => in_array($r['key'], $excluded, true))
            ->values()
            ->all();
    }

    /**
     * The roles whose permission columns this viewer may see.
     *
     * @param  array<int, array<string, string>>  $portalRoles
     * @return array<int, array<string, mixed>>
     */
    public static function visiblePermissionRoles(?User $viewer, array $portalRoles): array
    {
        return collect($portalRoles)
            ->reject(fn (array $r) => in_array($r['key'], ['student', 'parent'], true))
            ->filter(fn (array $r) => self::canSeeRole($viewer, $r['key']))
            ->map(fn (array $r) => [
                ...$r,
                // A column an Administrator may read but not change renders as
                // a chip rather than a dropdown — an editable-looking control
                // that refuses on save is worse than one that never offered.
                'editable' => self::canManageRole($viewer, $r['key']),
            ])
            ->values()
            ->all();
    }

    /** A short line for the screen, so the boundary is visible and not just enforced. */
    public static function scopeNote(?User $viewer): string
    {
        return self::isSuper($viewer)
            ? 'Signed in as Super Administrator — you manage Administrators and system-wide permissions.'
            : 'Administrators are created and re-permissioned by the Super Administrator. You manage school personnel accounts.';
    }
}
