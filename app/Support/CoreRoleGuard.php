<?php

namespace App\Support;

use App\Models\User;

class CoreRoleGuard
{
    public const PROTECTED_ROLES = ['admin', 'super-admin'];

    /**
     * Normalize a role name for reserved/protected comparisons.
     * Does not mutate persisted records — comparison only.
     */
    public static function normalizeRoleName(?string $name): string
    {
        return strtolower(trim((string) $name));
    }

    public static function isReservedRoleName(?string $name): bool
    {
        return in_array(
            self::normalizeRoleName($name),
            self::PROTECTED_ROLES,
            true
        );
    }

    /**
     * Block operations that would leave zero holders of a canonical core role.
     * Counts Spatie role records named exactly admin / super-admin only.
     *
     * @param  string|null  $newRole  Replacement role for updates; null means deletion (all roles removed).
     */
    public static function ensureNotRemovingLastCoreRoleHolder(
        User $target,
        ?string $newRole = null
    ): void {
        $normalizedNew = $newRole === null
            ? null
            : self::normalizeRoleName($newRole);

        foreach (self::PROTECTED_ROLES as $coreRole) {
            if (! $target->hasRole($coreRole)) {
                continue;
            }

            if ($normalizedNew === $coreRole) {
                continue;
            }

            if (User::role($coreRole)->count() > 1) {
                continue;
            }

            if ($newRole === null) {
                abort(
                    403,
                    "The last {$coreRole} account cannot be deleted."
                );
            }

            abort(
                403,
                "The last {$coreRole} cannot be demoted."
            );
        }
    }
}
