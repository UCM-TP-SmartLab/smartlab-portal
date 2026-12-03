<?php
declare(strict_types=1);

namespace App\Core;

final class ProtectedApi
{
    public static function run(array $roles, bool $write, callable $operation, int $status = 200): void
    {
        // TODO: Doplniť implementáciu.
    }

    public static function body(): array
    {
        // TODO: Doplniť implementáciu.
    }

    public static function id(string $id): string
    {
        // TODO: Doplniť implementáciu.
    }

    public static function text(mixed $value, int $max, bool $required = true): string
    {
        // TODO: Doplniť implementáciu.
    }
}
