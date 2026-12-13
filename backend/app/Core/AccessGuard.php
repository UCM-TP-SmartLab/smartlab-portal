<?php
declare(strict_types=1);

namespace App\Core;

use App\Repositories\AccountRepository;

/**
 * Kontrola prístupu k chráneným API endpointom.
 */
final class AccessGuard
{
    /**
     * Overí prihlásenie a požadované oprávnenie.
     */
    public static function requirePermission(
        AccountRepository $repository,
        string $permission
    ): bool {
        $personId = Auth::id();

        if ($personId === null) {
            Response::error(
                'UNAUTHENTICATED',
                'Používateľ nie je prihlásený.',
                401
            );
            return false;
        }

        $account = $repository->findByPersonId($personId);

        if (
            $account === null || 
            $account['stav_uctu'] !== 'aktivny'
        ) {
            Auth::logout();

            Response::error(
                'UNAUTHENTICATED',
                'Používateľský účet nie je dostupný.',
                401
            );
            return false;
        }

        $roles = Authorization::resolveRoles(
            $personId,
            $repository->findRolesByPersonId($personId)
        );

        if (!Authorization::hasPermission($roles, $permission)) {
            Response::error(
                'FORBIDDEN',
                'Nemáte potrebné oprávnenie.',
                403
            );
            return false;
        }

        return true;
    }
}