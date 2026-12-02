<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\ApiProblem;
use App\Core\ProtectedApi;
use App\Core\Router;
use PDO;

final class NotificationController
{
    private const array ROLES = ['student', 'manager', 'admin'];
    private const string SELECT = <<<'SQL'
        SELECT CAST(id AS CHAR) AS id, sprava AS message,
            DATE_FORMAT(datum_vytvorenia, '%Y-%m-%dT%H:%i:%sZ') AS createdAt,
            DATE_FORMAT(datum_precitania, '%Y-%m-%dT%H:%i:%sZ') AS readAt
        FROM notifikacie WHERE ziadatel_osoba_id = ?
        SQL;

    public static function register(Router $router): void
    {
        $router->add('GET', '/api/me/notifications', static fn () => ProtectedApi::run(
            self::ROLES, false, static function (PDO $db, array $identity): array {
                $query = $db->prepare(self::SELECT . ' ORDER BY id DESC');
                $query->execute([$identity['id']]);
                return $query->fetchAll();
            }
        ));
        $router->add('PATCH', '/api/me/notifications/{id}', static fn (string $id) => ProtectedApi::run(
            self::ROLES, true, static function (PDO $db, array $identity) use ($id): array {
                $params = [$identity['id'], ProtectedApi::id($id)];
                $update = $db->prepare('UPDATE notifikacie SET datum_precitania = COALESCE(datum_precitania, UTC_TIMESTAMP())
                    WHERE ziadatel_osoba_id = ? AND id = ?');
                $update->execute($params);
                $query = $db->prepare(self::SELECT . ' AND id = ?');
                $query->execute($params);
                return $query->fetch() ?: throw new ApiProblem('NOTIFICATION_NOT_FOUND', 'Notifikácia sa nenašla.', 404);
            }
        ));
    }
}
