<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Core\AccessGuard;
use App\Repositories\AccountRepository;
use App\Services\AccountService;
use InvalidArgumentException;

/**
 * Controller pre registráciu používateľov
 * a rozhodovanie o čakajúcich účtoch.
 */
final class AccountController
{
    public function __construct(
        private readonly AccountRepository $repository,
        private readonly AccountService $service
    ) {
    }

    /**
     * Spracuje registráciu nového používateľa.
     */
    public function register(): void
    {
        header('Cache-Control: no-store');

        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (
            strtolower(trim(explode(';', $contentType)[0]))
                !== 'application/json'
        ) {
            Response::error(
                'UNSUPPORTED_MEDIA_TYPE',
                'Ocakava sa application/json.',
                415
            );

            return;
        }

        $data = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (!is_array($data)) {
            Response::error(
                'INVALID_INPUT',
                'Neplatne JSON udaje.',
                400
            );

            return;
        }

        $requiredFields = [
            'firstName',
            'lastName',
            'email',
            'phone',
            'password',
            'role',
        ];

        foreach ($requiredFields as $field) {
            if (
                !isset($data[$field]) ||
                !is_string($data[$field])
            ) {
                Response::error(
                    'INVALID_INPUT',
                    "Neplatne alebo chybajuce pole: $field.",
                    400
                );

                return;
            }
        }

        try {
            $personId = $this->service->register(
                $data['firstName'],
                $data['lastName'],
                $data['email'],
                $data['phone'],
                $data['password'],
                $data['role']
            );

            Response::json([
                'data' => [
                    'id' => $personId,
                    'status' => 'pending',
                ],
            ], 201);
        } catch (InvalidArgumentException $e) {
            Response::error(
                'INVALID_INPUT',
                $e->getMessage(),
                400
            );
        }
    }

    /**
     * Vráti zoznam účtov čakajúcich na schválenie.
     */
    public function getPendingAccounts(): void
    {
        header('Cache-Control: no-store');

        if (!AccessGuard::requirePermission(
            $this->repository,
            'accounts:read_pending'
        )) {
            return;
        }

        Response::json([
            'data' => $this->service->getPendingAccounts(),
        ]);
    }

    /**
     * Overí platnosť identifikátora používateľa.
     */
    private function validatePersonId(string $id): int
    {
        if (
            !ctype_digit($id) ||
            filter_var(
                $id,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            ) === false
        ) {
            throw new InvalidArgumentException(
                'Neplatne ID pouzivatela.'
            );
        }

        return (int) $id;
    }

    /**
     * Spracuje schválenie alebo zamietnutie účtu.
     */
    private function decideAccount(
        string $id,
        bool $approved
    ): void {
        header('Cache-Control: no-store');

        $permission = $approved
            ? 'accounts:approve'
            : 'accounts:reject';

        if (!AccessGuard::requirePermission(
            $this->repository,
            $permission
        )) {
            return;
        }

        try {
            $personId = $this->validatePersonId($id);

            if ($approved) {
                $this->service->approveAccount($personId);
            } else {
                $this->service->rejectAccount($personId);
            }

            Response::json([
                'data' => [
                    'id' => $personId,
                    'status' => $approved
                        ? 'active'
                        : 'rejected',
                ],
            ]);
        } catch (InvalidArgumentException $e) {
            Response::error(
                'INVALID_INPUT',
                $e->getMessage(),
                400
            );
        }
    }

    /**
     * Schváli čakajúci používateľský účet.
     */
    public function approveAccount(string $id): void
    {
        $this->decideAccount($id, true);
    }

    /**
     * Zamietne čakajúci používateľský účet.
     */
    public function rejectAccount(string $id): void
    {
        $this->decideAccount($id, false);
    }
}