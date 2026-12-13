<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use App\Repositories\AccountRepository;
use App\Core\Authorization;
use App\Core\Csrf;

/**
 * Spracovanie HTTP požiadaviek súvisiacich s autentifikáciou.
 */
class AuthController
{
    /**
     * Overí prihlasovacie údaje a prihlási používateľa
     */
    public function login(AccountRepository $repository): void
    {
        $this->disableCache();

        $contentType = strtolower(trim(
            explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]
        ));

        if ($contentType !== 'application/json') {
            Response::error(
                'UNSUPPORTED_MEDIA_TYPE',
                'Požadovaný formát je application/json.',
                415
            );
            return;
        }

        // načítanie JSON údajov z HTTP požiadavky
        $data = json_decode(
            file_get_contents('php://input'),
            true
        );

        // Kontrola vstupných údajov
        if (
            !is_array($data) || 
            !isset($data['email'], $data['password']) || 
            !is_string($data['email']) || 
            !is_string($data['password'])
        ) {
            Response::error(
                'INVALID_INPUT',
                'Zadajte e-mail a heslo.',
                400
            );
            return;
        }

        $email = trim($data['email']);
        $password = $data['password'];

        // Validácia e-mailu a hesla.
        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL) || 
            strlen($email) > 100 || 
            $password === '' || 
            strlen($password) > 72 || 
            str_contains($password, "\0")
        ) {
            Response::error(
                'INVALID_INPUT',
                'Neplatný formát prihlasovacích údajov.',
                400
            );
            return;
        }

        // Vyhľadávanie používateľského účtu.
        $account = $repository->findByEmail($email);

        // Overenie účtu a hesla.
        if (
            $account === null ||
            $account['stav_uctu'] !== 'aktivny' || 
            !password_verify($password, $account['hash_hesla'])
        ) {
            Response::error(
                'LOGIN_FAILED',
                'Neplatné prihlasovacie údaje.',
                401
            );
            return;
        }

        // Zostavenie údajov používateľa.
        $user = $this->buildUserData($account, $repository);

        // vytvorenie prihlásenej session.
        Auth::login($user['id']);

        Response::json([
            'user' => $user,
            'csrfToken' => Csrf::generate()
        ]);
    }
    
    /**
     * Vráti informáciu o aktuálnom prihlásení.
     */
    public function me(AccountRepository $repository): void
    {
        $this->disableCache();

        $personId = Auth::id();

        if ($personId === null) {
            Response::error(
                'UNAUTHENTICATED',
                'Používateľ nie je prihlásený.',
                401
            );
            return;
        }


        $account = $repository->findByPersonId($personId);

        if (
            $account === null || 
            $account['stav_uctu'] !== 'aktivny'
        ) {
            Auth::logout();

            Response::error(
                'UNAUTHENTICATED',
                'Používateľský účet nie je dostupný.',
                401
            );
            return;
        }

        Response::json([
            'user' => $this->buildUserData($account, $repository),
            'csrfToken' => Csrf::token()
        ]);
    }

    /**
     * Odhlási aktuálne prihlásenie používateľa.
     */
    public function logout(): void
    {
        Auth::logout();

        $this->disableCache();

        Response::json([
            'message' => 'Používateľ bol odhlásený.'
        ]);
    }

    /**
     * Zostaví údaje používateľa vrátane rolí a oprávnení.
     */
    private function buildUserData(
        array $account,
        AccountRepository $repository
    ): array {
        $personId = (int) $account['osoba_id'];

        $roles = Authorization::resolveRoles(
            $personId,
            $repository->findRolesByPersonId($personId)
        );

        $permissions = Authorization::resolvePermissions($roles);

        return [
            'id' => $personId,
            'firstName' => $account['meno'],
            'lastName' => $account['priezvisko'],
            'email' => $account['email'],
            'roles' => $roles,
            'permissions' => $permissions,
        ];
    }

    /**
     * Zakáže ukladanie HTTP odpovede do cache.
     */
    private function disableCache(): void
    {
        header('Cache-Control: no-store');
        header('Pragma: no-cache');
    }
}