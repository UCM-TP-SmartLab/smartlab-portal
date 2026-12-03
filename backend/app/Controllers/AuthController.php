<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Router;

final class AuthController
{
    public static function register(Router $router): void
    {
        // TODO: Zaregistrovať prihlásenie, obnovenie relácie a odhlásenie.
    }

    private static function login(): void
    {
        // TODO: Doplniť implementáciu.
    }

    private static function me(): void
    {
        // TODO: Doplniť implementáciu.
    }

    private static function logout(): void
    {
        // TODO: Doplniť implementáciu.
    }

    public static function acceptsOrigin(): bool
    {
        // TODO: Doplniť implementáciu.
    }

    private static function respond(?array $identity, ?string $token): void
    {
        // TODO: Doplniť implementáciu.
    }

    private static function unavailable(): void
    {
        // TODO: Doplniť implementáciu.
    }
}
