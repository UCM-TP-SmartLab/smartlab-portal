<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Router;
use DateTimeZone;

final class ResourceController
{
    public static function register(Router $router): void
    {
        // TODO: Zaregistrovať katalóg, dostupnosť, kalendár ICS a obrázky zdrojov.
    }

    private static function image(string $filename): void
    {
        // TODO: Doplniť implementáciu.
    }

    private static function availability(string $kind, string $id, bool $calendar = false): void
    {
        // TODO: Doplniť implementáciu.
    }

    private static function renderAvailability(string $kind, string $id, bool $calendar): void
    {
        // TODO: Doplniť implementáciu.
    }

    private static function calendar(string $resourceId, array $rows, DateTimeZone $utc): void
    {
        // TODO: Doplniť implementáciu.
    }

    private static function catalog(string $kind, ?string $id = null): void
    {
        // TODO: Doplniť implementáciu.
    }
}
