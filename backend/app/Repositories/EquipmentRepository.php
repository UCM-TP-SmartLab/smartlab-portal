<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * Repository pre prístup k údajom o vybavení SmartLab.
 *
 * Aktuálnu dostupnosť vybavenia získava z databázového
 * pohľadu AKTUALNA_DOSTUPNOST_VYBAVENIA.
 */
final class EquipmentRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
    * Načíta všetko vybavenie vrátane aktuálneho
    * dostupného množstva, zoradené podľa názvu.
    */
    public function findAll(): array
    {
        $sql = 'SELECT
                    v.vybavenie_id,
                    v.nazov,
                    v.typ,
                    v.moznosti_pouzitia,
                    v.popis,
                    v.celkove_mnozstvo,
                    v.poskodene_mnozstvo,
                    d.dostupne_mnozstvo
                FROM VYBAVENIE v
                INNER JOIN AKTUALNA_DOSTUPNOST_VYBAVENIA d
                    ON d.vybavenie_id = v.vybavenie_id
                ORDER BY v.nazov';

        $stmt = $this->pdo->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
    * Načíta detail vybavenia podľa identifikátora.
    *
    * Ak vybavenie neexistuje, vráti null.
    */
    public function findById(int $id): ?array
    {
        $sql = 'SELECT
                    v.vybavenie_id,
                    v.nazov,
                    v.typ,
                    v.moznosti_pouzitia,
                    v.popis,
                    v.celkove_mnozstvo,
                    v.poskodene_mnozstvo,
                    d.dostupne_mnozstvo
                FROM VYBAVENIE v
                INNER JOIN AKTUALNA_DOSTUPNOST_VYBAVENIA d
                    ON d.vybavenie_id = v.vybavenie_id
                WHERE v.vybavenie_id = :id';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        $equipment = $stmt->fetch(PDO::FETCH_ASSOC);

        return $equipment === false ? null : $equipment;
    }
}