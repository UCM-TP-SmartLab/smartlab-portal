<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Router;
use PDO;

final class AdminController
{
    public static function register(Router $router): void
    {
        // TODO: Zaregistrovať správu zdrojov, obrázkov, používateľov a rolí.
    }

    private static function save(PDO $db, ?string $id): array
    {
        // TODO: Doplniť implementáciu.
    }

    private static function hours(mixed $value): ?string
    {
        // TODO: Doplniť implementáciu.
    }

    private static function find(PDO $db, string $id, bool $lock = false): array
    {
        // TODO: Doplniť implementáciu.
    }

    private static function resource(array $row): array
    {
        // TODO: Doplniť implementáciu.
    }

    private static function users(PDO $db, ?string $id = null): array
    {
        // TODO: Doplniť implementáciu.
    }

    private static function setRoles(PDO $db, string $id): array
    {
        // TODO: Doplniť implementáciu.
    }

    private static function upload(PDO $db, string $id): array
    {
        // TODO: Doplniť implementáciu.
    }
}
