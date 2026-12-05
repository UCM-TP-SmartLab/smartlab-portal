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

    /**
     * Vyhľadá používateľa podľa ID osoby.
     */
    public function findByPersonId(int $personId): ?array
    {
        $sql = "
            SELECT
                o.osoba_id,
                o.meno,
                o.priezvisko,
                o.email,
                u.stav_uctu
            FROM osoba o
            INNER JOIN prihlasovacie_ucty u
                ON u.osoba_osoba_id = o.osoba_id
            WHERE o.osoba_id = :person_id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['person_id' => $personId]);

        $account = $stmt->fetch();

        return $account === false ? null : $account;
    }

    /**
     * Vráti všetky roly priradené konkrétnej osobe.
     * 
     * @return string[]
     */
    public function findRolesByPersonId(int $personId): array
    {
        $sql = "
        SELECT 'student' AS rola
        FROM student
        WHERE osoba_id = :student_id

        UNION ALL

        SELECT 'teacher' AS rola
        FROM vyucujuci
        WHERE osoba_id = :teacher_id

        UNION ALL

        SELECT 'manager' AS rola
        FROM spravca
        WHERE osoba_id = :manager_id

        UNION ALL

        SELECT 'trnava_partner' AS rola
        FROM partner_mesto_trnava
        WHERE osoba_id = :partner_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'student_id' => $personId,
            'teacher_id' => $personId,
            'manager_id' => $personId,
            'partner_id' => $personId
        ]);

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}