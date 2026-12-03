<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ResourceRepository
{
    public function __construct(private readonly PDO $db)
    {
        // TODO: Doplniť implementáciu.
    }

    public function list(string $kind): array
    {
        // TODO: Doplniť implementáciu.
    }

    public function find(string $kind, string $id): ?array
    {
        // TODO: Doplniť implementáciu.
    }

    public function occupied(string $id, string $from, string $to): array
    {
        // TODO: Doplniť implementáciu.
    }

    private static function resource(array $row): array
    {
        // TODO: Doplniť implementáciu.
    }
}
