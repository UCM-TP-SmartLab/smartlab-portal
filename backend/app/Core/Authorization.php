<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Správa používateľských rolí a oprávnení.
 */
final class Authorization
{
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
}