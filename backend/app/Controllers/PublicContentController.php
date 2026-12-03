<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Router;

final class PublicContentController
{
    public static function register(Router $router): void
    {
        // TODO: Zaregistrovať zoznam a detail publikovaného obsahu.
    }

    private static function respond(string $kind, ?string $slug = null): void
    {
        // TODO: Doplniť implementáciu.
    }

    private static function entry(array $row): array
    {
        // TODO: Doplniť implementáciu.
    }
}
