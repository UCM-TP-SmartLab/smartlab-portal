<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;
use InvalidArgumentException;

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

    /**
     * Overí, či už existuje osoba s danou e-mailovou adresou.
     */
    public function existsByEmail(string $email): bool
    {
        $sql = "
            SELECT EXISTS (
                SELECT 1
                FROM osoba
                WHERE email = :email
            )
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['email' => $email]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Vytvorí novú osobu a vráti jej identifikátor
     */
    public function createPerson(
        string $firstName,
        string $lastName,
        string $email,
        string $phone
    ): int {
        $sql = "
            INSERT INTO osoba (
                meno,
                priezvisko,
                email,
                telefonne_cislo
            ) VALUES (
                :firstName,
                :lastName,
                :email,
                :phone
            )
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'firstName' => $firstName,
            'lastName' => $lastName,
            'email' => $email,
            'phone' => $phone
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Vytvorí prihlasovací účet čakajúci na schválenie.
     */
    public function createAccount(
        int $personId,
        string $passwordHash
    ): int {
        $sql = "
            INSERT INTO prihlasovacie_ucty (
                osoba_osoba_id,
                hash_hesla,
                stav_uctu
            ) VALUES (
                :personId,
                :passwordHash,
                'cakajuci'
            )
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'personId' => $personId,
            'passwordHash' => $passwordHash
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Priradí osobe rolu prostredníctvom príslušnej
     * databázovej tabuľky.
     */
    public function assignRole(
        int $personId,
        string $role
    ): void {
        $table = match ($role) {
            'student' => 'student',
            'teacher' => 'vyucujuci',
            'manager' => 'spravca',
            'trnava_partner' => 'partner_mesto_trnava',
            default => throw new InvalidArgumentException(
                'Nepodporovana rola pouzivatela.'
            )
        };

        $sql = "
            INSERT INTO $table (osoba_id)
            VALUES (:personId)
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['personId' => $personId]);
    }

    /**
     * Vráti používateľské účty čakajúce na schválenie
     *
     * Výsledok neobsahuje hashe hesiel.
     */
    public function findPendingAccounts(): array
    {
        $sql = "
            SELECT
                o.osoba_id,
                o.meno,
                o.priezvisko,
                o.email,
                o.telefonne_cislo,
                u.stav_uctu
            FROM osoba o
            INNER JOIN prihlasovacie_ucty u
                ON u.osoba_osoba_id = o.osoba_id
            WHERE u.stav_uctu = 'cakajuci'
            ORDER BY o.osoba_id ASC
        ";

        $stmt = $this->pdo->query($sql);

        return $stmt->fetchAll();
    }

    /**
     * Schváli alebo zamietne čakajúci používateľský účet.
     *
     * Vráti true, ak bol stav účtu úspešne zmenený.
     */
    public function decideAccount(
        int $personId,
        bool $approved
    ): bool {
        $sql = "
            UPDATE prihlasovacie_ucty
            SET stav_uctu = :status
            WHERE osoba_osoba_id = :personId
                AND stav_uctu = 'cakajuci'
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'status' => $approved ? 'aktivny' : 'zamietnuty',
            'personId' => $personId
        ]);

        return $stmt->rowCount() === 1;
    }
}