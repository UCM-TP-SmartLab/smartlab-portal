<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * Repository pre prístup k údajom o priestoroch SmartLab.
 *
 * Zabezpečuje načítanie priestorov vrátane ich kapacity,
 * umiestnenia a otváracích hodín.
 */
final class SpaceRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    /**
    * Načíta všetky priestory zoradené podľa názvu.
    */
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

    /**
    * Načíta detail priestoru podľa identifikátora.
    *
    * Ak priestor neexistuje, vráti null.
    */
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