<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Router;
use PDO;

final class RequestController
{
    public static function register(Router $router): void
    {
        // TODO: Zaregistrovať rezervácie, žiadosti o prístup a rozhodnutia správcu.
    }

    private static function decide(PDO $db, bool $reservation, string $id, string $actor): array
    {
        // TODO: Doplniť implementáciu.
    }
}
