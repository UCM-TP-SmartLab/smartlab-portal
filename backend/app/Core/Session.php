<?php
declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function start(): void
    {
        // TODO: Doplniť implementáciu.
    }

    public static function authenticate(string $personId): string
    {
        // TODO: Doplniť implementáciu.
    }

    public static function personId(): ?string
    {
        // TODO: Doplniť implementáciu.
    }

    public static function token(): ?string
    {
        // TODO: Doplniť implementáciu.
    }

    public static function matchesToken(string $token): bool
    {
        // TODO: Doplniť implementáciu.
    }

    public static function destroy(): void
    {
        // TODO: Doplniť implementáciu.
    }
}
