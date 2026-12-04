<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * Prístup k údajom používateľských účtov v databáze.
 */
final class AccountRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {

    }

    /**
     * Vyhľadá používateľský účet podľa e-mailovej adresy.
     */
    public function findByEmail(string $email): ?array
    {
        $sql = "
            SELECT
                o.osoba_id,
                o.meno,
                o.priezvisko,
                o.email,
                u.hash_hesla,
                u.stav_uctu
            FROM osoba o
            INNER JOIN prihlasovacie_ucty u
                ON u.osoba_osoba_id = o.osoba_id
            WHERE o.email = :email
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['email' => $email]);

        $account = $stmt->fetch();

        return $account === false ? null : $account;
    }
}