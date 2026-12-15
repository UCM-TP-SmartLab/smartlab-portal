<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Správa používateľských rolí a oprávnení.
 */
final class Authorization
{
    private const ROLE_PERMISSIONS = [
        'student' => [
            'reservations:create',
            'reservations:read_own',
            'reservations:cancel_own',
        ],

        'teacher' => [
            'reservations:create',
            'reservations:read_own',
            'reservations:cancel_own',
        ],

        'trnava_partner' => [
            'reservations:create',
            'reservations:read_own',
            'reservations:cancel_own',
        ],

        'manager' => [
            'reservations:create',
            'reservations:read_own',
            'reservations:cancel_own',
            'reservations:read_assigned',
            'reservations:approve',
            'reservations:reject',
            'spaces:manage_assigned',
            'equipment:manage_assigned',
        ],

        'admin' => [
            'spaces:manage_all',
            'equipment:manage_all',
            'accounts:read_pending',
            'accounts:approve',
            'accounts:reject',
        ],
    ];

    /**
     * Doplní administrátorskú rolu podľa konfigurácie.
     *
     * @param string[] $roles
     * @return string[]
     */
    public static function resolveRoles(
        int $personId,
        array $roles
    ): array {
        $adminIds = array_map(
            'trim',
            explode(',', $_ENV['ADMIN_PERSON_IDS'] ?? '')
        );

        $eligibleForAdmin =
            in_array('manager', $roles, true) ||
            in_array('teacher', $roles, true);

        if (
            $eligibleForAdmin &&
            in_array((string) $personId, $adminIds, true)
        ) {
            $roles[] = 'admin';
        }

        return array_values(array_unique($roles));
    }

    /**
     * Získa oprávnenia zo všetkých rolí používateľa
     *
     * @param string[] $roles
     * @return string[]
     */
    public static function resolvePermissions(array $roles): array
    {
        $permissions = [];

        foreach ($roles as $role) {
            $permissions = array_merge(
                $permissions,
                self::ROLE_PERMISSIONS[$role] ?? []
            );
        }

        return array_values(array_unique($permissions));
    }

    /**
     * Overí, či používateľ disponuje požadovaným oprávnením.
     *
     * @param string[] $roles
     */
    public static function hasPermission(
        array $roles,
        string $permissions
    ): bool {
        return in_array(
            $permissions,
            self::resolvePermissions($roles),
            true
        );
    }
}