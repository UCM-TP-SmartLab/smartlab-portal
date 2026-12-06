<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class SpaceRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    // Získanie zoznamu všetkých priestorov.
    public function findAll(): array
    {
        $sql = 'SELECT
                    priestor_id,
                    nazov,
                    typ,
                    umiestnenie,
                    kapacita,
                    popis,
                    pondelok,
                    utorok,
                    streda,
                    stvrtok,
                    piatok,
                    sobota,
                    nedela
                FROM PRIESTOR
                ORDER BY nazov';

        $stmt = $this->pdo->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Získanie konkrétneho priestoru podľa ID.
    public function findById(int $id): ?array
    {
        $sql = 'SELECT
                    priestor_id,
                    nazov,
                    typ,
                    umiestnenie,
                    kapacita,
                    popis,
                    pondelok,
                    utorok,
                    streda,
                    stvrtok,
                    piatok,
                    sobota,
                    nedela
                FROM PRIESTOR
                WHERE priestor_id = :id';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        $space = $stmt->fetch(PDO::FETCH_ASSOC);

        return $space === false ? null : $space;
    }
}