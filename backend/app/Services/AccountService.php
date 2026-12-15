<?php
declare(strict_types=1);

namespace App\Services;

use PDO;
use PDOException;
use InvalidArgumentException;
use Throwable;
use App\Repositories\AccountRepository;

/**
 * Zabezpečuje registráciu používateľov,
 * validáciu registračných údajov a rozhodovanie
 * o používateľských účtoch.
 */
final class AccountService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly AccountRepository $repository
    ) {

    }

    /**
     * Overí meno alebo priezvisko používateľa.
     */
    private function validateName(
        string $value,
        string $field
    ): string {
        $value = trim($value);

        if (
            $value === '' ||
            mb_strlen($value, 'UTF-8') > 50
        ) {
            throw new InvalidArgumentException(
                "$field musi obsahovat 1 až 50 znakov."
            );
        }

        return $value;
    }

    /**
     * Overí formát e-mailovej adresy a jej dĺžku.
     */
    private function validateEmail(string $email): string
    {
        $email = strtolower(trim($email));

        if (
            strlen($email) > 100 ||
            filter_var(
                $email,
                FILTER_VALIDATE_EMAIL
            ) === false
        ) {
            throw new InvalidArgumentException(
                'Neplatna emailova adresa.'
            );
        }

        return $email;
    }

    /**
     * Overí telefónne číslo používateľa
     */
    private function validatePhone(string $phone): string
    {
        $phone = trim($phone);

        if (
            strlen($phone) > 30 ||
            !preg_match('/^\+?[0-9 ()-]+$/D', $phone) ||
            !preg_match('/[0-9]/', $phone)
        ) {
            throw new InvalidArgumentException(
                'Neplatne telefonne cislo.'
            );
        }

        return $phone;
    }

    /**
     * Overí minimálnu dĺžku hesla a obmedzenia
     * používaného algoritmu hashovania.
     */
    private function validatePassword(string $password): void
    {
        if (
            mb_strlen($password, 'UTF-8') < 8 ||
            strlen($password) > 72 ||
            str_contains($password, "\0") ||
            trim($password) === ''
        ) {
            throw new InvalidArgumentException (
                'Heslo musi mat aspon 8 znakov '
                . 'a najviac 72 bajtov.'
            );
        }
    }

    /**
     * Overí požadovanú rolu a príslušnú
     * e-mailovú doménu.
     */
    private function validateRegistrationRole(
        string $role,
        string $email
    ): void {
        $allowedDomain = match ($role) {
            'student', 'teacher' => 'ucm.sk',
            'trnava_partner' => 'trnava.sk',
            default => throw new InvalidArgumentException(
                'Nepovolena registracna rola.'
            )
        };

        $domain = substr(
            $email,
            strrpos($email, '@') + 1
        );

        if ($domain !== $allowedDomain) {
            throw new InvalidArgumentException(
                'Emailova domena nezodpoveda '
                . 'pozadovanej role.'
            );
        }
    }

    /**
     * Zaregistruje používateľa a vytvorí účet
     * čakajúci na schválenie administrátorom.
     *
     * Vytvorenie osoby, účtu a roly prebieha
     * v jednej databázovej transakcii.
     */
    public function register(
        string $firstName,
        string $lastName,
        string $email,
        string $phone,
        string $password,
        string $role
    ): int {
        $firstName = $this->validateName(
            $firstName,
            'Meno'
        );

        $lastName = $this->validateName(
            $lastName,
            'Priezvisko'
        );

        $email = $this->validateEmail($email);
        $phone = $this->validatePhone($phone);

        $this->validatePassword($password);
        $this->validateRegistrationRole($role, $email);

        $passwordHash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $this->pdo->beginTransaction();

        try {
            if ($this->repository->existsByEmail($email)) {
                throw new InvalidArgumentException(
                    'Registraciu nie je mozne dokoncit.'
                );
            }

            $personId = $this->repository->createPerson(
                $firstName,
                $lastName,
                $email,
                $phone
            );

            $this->repository->createAccount(
                $personId,
                $passwordHash
            );

            $this->repository->assignRole(
                $personId,
                $role
            );

            $this->pdo->commit();

            return $personId;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            // Ošetrenie súbežnej registrácie
            // s rovnakou e-mailovou adresou.
            if (
                $e instanceof PDOException
                && (int) ($e->errorInfo[1] ?? 0) === 1062
            ) {
                throw new InvalidArgumentException(
                    'Registraciu nie je mozne dokoncit.',
                    0,
                    $e
                );
            }

            throw $e;
        }
    }

    /**
     * Vráti čakajúce účty vrátane požadovaných rolí.
     */
    public function getPendingAccounts(): array
    {
        $accounts = [];

        foreach (
            $this->repository->findPendingAccounts()
            as $row
        ) {
            $personId = (int) $row['osoba_id'];

            $accounts[] = [
                'id' => $personId,
                'firstName' => $row['meno'],
                'lastName' => $row['priezvisko'],
                'email' => $row['email'],
                'phone' => $row['telefonne_cislo'],
                'status' => 'pending',
                'roles' => $this->repository
                    ->findRolesByPersonId($personId)
            ];
        }

        return $accounts;
    }

    /**
     * Zmení stav čakajúceho používateľa účtu.
     */
    private function decideAccount(
        int $personId,
        bool $approved
    ): void {
        if ($personId <= 0) {
            throw new InvalidArgumentException(
                'Neplatne ID pouzivatela.'
            );
        }

        if ($approved) {
            $roles = $this->repository
                ->findRolesByPersonId($personId);

            if (
                $roles === [] ||
                in_array('manager', $roles, true)
            ) {
                throw new InvalidArgumentException(
                    'Ucet nema podporovane roly '
                    . 'pre schvalenie.'
                );
            }
        }

        if (
            !$this->repository->decideAccount(
                $personId,
                $approved
            )
        ) {
            throw new InvalidArgumentException(
                'Ucet neexistuje alebo uz bolo '
                . 'o nom rozhodnute.'
            );
        }
    }

    /**
     * Schváli čakajúci používateľský účet.
     */
    public function approveAccount(int $personId): void {
        $this->decideAccount($personId, true);
    }

    /**
     * Zamietne čakajúci používateľský účet
     */
    public function rejectAccount(int $personId): void {
        $this->decideAccount($personId, false);
    }
}