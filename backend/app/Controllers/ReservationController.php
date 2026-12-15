<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\AccessGuard;
use App\Core\Auth;
use App\Core\Response;
use App\Repositories\AccountRepository;
use App\Services\ReservationService;
use InvalidArgumentException;

/**
 * Spracovanie API požiadaviek týkajúcich sa rezervácií.
 */
final class ReservationController
{
    /**
     * Inicializuje službu rezervácií a repository účtov.
     */
    public function __construct(
        private readonly ReservationService $service,
        private readonly AccountRepository $accountRepository
    ) {
    }

    /**
     * Vytvorí rezerváciu jedného alebo viacerých priestorov
     * pre prihláseného používateľa.
     */
    public function createSpaceReservation(): void
    {
        if (!AccessGuard::requirePermission(
            $this->accountRepository,
            'reservations:create'
        )) {
            return;
        }

        $personId = Auth::id();

        $contentType = strtolower(trim(explode(
            ';',
            $_SERVER['CONTENT_TYPE'] ?? ''
        )[0]));

        if ($contentType !== 'application/json') {
            Response::error(
                'UNSUPPORTED_MEDIA_TYPE',
                'Požiadavka musí obsahovať JSON.',
                415
            );
            return;
        }

        $data = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (
            !is_array($data) ||
            !isset(
                $data['spaceIds'],
                $data['purpose'],
                $data['start'],
                $data['end']
            ) ||
            !is_array($data['spaceIds']) ||
            !array_is_list($data['spaceIds']) ||
            !is_string($data['purpose']) ||
            !is_string($data['start']) ||
            !is_string($data['end'])
        ) {
            Response::error(
                'INVALID_INPUT',
                'Neplatné vstupné údaje rezervácie.',
                400
            );
            return;
        }

        try {
            $reservationId = $this->service
                ->createSpaceReservation(
                    $personId,
                    $data['spaceIds'],
                    $data['purpose'],
                    $data['start'],
                    $data['end']
                );

            Response::json([
                'data' => [
                    'id' => $reservationId,
                    'status' => 'pending'
                ]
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
     * Vytvorí rezerváciu jednej alebo viacerých položiek
     * vybavenia pre prihláseného používateľa.
     *
     * Overí oprávnenie používateľa, formát požiadavky
     * a základnú štruktúru vstupných údajov.
     * Samotnú aplikačnú logiku zabezpečuje služba rezervácií.
     */
    public function createEquipmentReservation(): void
    {
        if (!AccessGuard::requirePermission(
            $this->accountRepository,
            'reservations:create'
        )) {
            return;
        }

        $personId = Auth::id();

        $contentType = strtolower(trim(explode(
            ';',
            $_SERVER['CONTENT_TYPE'] ?? ''
        )[0]));

        if ($contentType !== 'application/json') {
            Response::error(
                'UNSUPPORTED_MEDIA_TYPE',
                'Požiadavka musí obsahovať JSON.',
                415
            );
            return;
        }

        $data = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (
            !is_array($data) ||
            !isset(
                $data['items'],
                $data['purpose'],
                $data['start'],
                $data['end']
            ) ||
            !is_array($data['items']) ||
            !array_is_list($data['items']) ||
            !is_string($data['purpose']) ||
            !is_string($data['start']) ||
            !is_string($data['end'])
        ) {
            Response::error(
                'INVALID_INPUT',
                'Neplatné vstupné údaje rezervácie.',
                400
            );
            return;
        }

        try {
            $reservationId = $this->service
                ->createEquipmentReservation(
                    $personId,
                    $data['items'],
                    $data['purpose'],
                    $data['start'],
                    $data['end']
                );

            Response::json([
                'data' => [
                    'id' => $reservationId,
                    'status' => 'pending'
                ]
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
     * Vráti všetky vlastné rezervácie prihláseného
     * používateľa vrátane rezervovaných položiek.
     *
     * Identifikátor používateľa získava zo session,
     * čím zabraňuje prístupu k rezerváciám iných osôb.
     */
    public function getOwnReservations(): void
    {
        if (!AccessGuard::requirePermission(
            $this->accountRepository,
            'reservations:read_own'
        )) {
            return;
        }

        $personId = Auth::id();

        $reservations = $this->service
            ->getOwnReservations($personId);

        header('Cache-Control: no-store');

        Response::json([
            'data' => $reservations
        ]);
    }

    /**
     * Zruší vlastnú rezerváciu prihláseného používateľa.
     *
     * Overí oprávnenie, identifikátor rezervácie,
     * typ rezervácie a formát vstupných údajov.
     * Podľa typu zavolá príslušnú metódu servisnej vrstvy.
     */
    public function cancelReservation(
        string $type,
        string $id
    ): void {
        if (!AccessGuard::requirePermission(
            $this->accountRepository,
            'reservations:cancel_own'
        )) {
            return;
        }

        $personId = Auth::id();

        if (!in_array($type, ['space', 'equipment'], true)) {
            Response::error(
                'INVALID_INPUT',
                'Neplatný typ rezervácie.',
                400
            );
            return;
        }

        if (
            !ctype_digit($id) ||
            filter_var(
                $id,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            ) === false
        ) {
            Response::error(
                'INVALID_INPUT',
                'Neplatné ID rezervácie.',
                400
            );
            return;
        }

        $reservationId = (int) $id;

        $contentType = strtolower(trim(explode(
            ';',
            $_SERVER['CONTENT_TYPE'] ?? ''
        )[0]));

        if ($contentType !== 'application/json') {
            Response::error(
                'UNSUPPORTED_MEDIA_TYPE',
                'Požiadavka musí obsahovať JSON.',
                415
            );
            return;
        }

        $data = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (
            !is_array($data) ||
            !isset($data['reason']) ||
            !is_string($data['reason'])
        ) {
            Response::error(
                'INVALID_INPUT',
                'Neplatný dôvod zrušenia rezervácie.',
                400
            );
            return;
        }

        try {
            if ($type === 'space') {
                $this->service->cancelSpaceReservation(
                    $personId,
                    $reservationId,
                    $data['reason']
                );
            } else {
                $this->service->cancelEquipmentReservation(
                    $personId,
                    $reservationId,
                    $data['reason']
                );
            }

            header('Cache-Control: no-store');

            Response::json([
                'data' => [
                    'id' => $reservationId,
                    'type' => $type,
                    'status' => 'cancelled'
                ]
            ], 200);

        } catch (InvalidArgumentException $e) {
            Response::error(
                'INVALID_INPUT',
                $e->getMessage(),
                400
            );
        }
    }

    /**
     * Vráti zoznam rezervácií pridelených
     * aktuálne prihlásenému správcovi.
     *
     * Overuje oprávnenie používateľa a identifikátor
     * správcu získava z autentifikovanej relácie.
     */
    public function getAssignedReservations(): void
    {
        if (!AccessGuard::requirePermission(
            $this->accountRepository,
            'reservations:read_assigned'
        )) {
            return;
        }

        $managerId = Auth::id();

        $reservations = $this->service
            ->getAssignedReservations($managerId);

        header('Cache-Control: no-store');

        Response::json([
            'data' => $reservations
        ]);
    }

    /**
     * Overí typ a identifikátor rezervácie
     * pred spracovaním rozhodnutia správcu.
     */
    private function validateDecisionTarget(
        string $type,
        string $id
    ): int {
        if (!in_array($type, ['space', 'equipment'], true)) {
            throw new InvalidArgumentException(
                'Neplatny typ rezervacie.'
            );
        }

        if (!ctype_digit($id)) {
            throw new InvalidArgumentException(
                'Neplatny identifikator rezervacie.'
            );
        }

        $reservationId = filter_var(
            $id,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($reservationId === false) {
            throw new InvalidArgumentException(
                'Neplatny identifikator rezervacie.'
            );
        }

        return $reservationId;
    }

    /**
     * Schváli rezerváciu pridelenú prihlásenému správcovi.
     *
     * Overí oprávnenie používateľa a odovzdá
     * spracovanie rozhodnutia servisnej vrstve
     */
    public function approveReservation(
        string $type,
        string $id
    ): void {
        if (!AccessGuard::requirePermission(
            $this->accountRepository,
            'reservations:approve'
        )) {
            return;
        }

        $managerId = Auth::id();

        try {
            $reservationId = $this->validateDecisionTarget(
                $type,
                $id
            );

            if ($type === 'space') {
                $this->service->approveSpaceReservation(
                    $managerId,
                    $reservationId
                );
            } else {
                $this->service->approveEquipmentReservation(
                    $managerId,
                    $reservationId
                );
            }

            header('Cache-Control: no-store');

            Response::json([
                'data' => [
                    'id' => $reservationId,
                    'type' => $type,
                    'status' => 'approved'
                ]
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
     * Zamietnutne rezerváciu pridelenú prihlásenému správcovi.
     *
     * Vyžaduje oprávnenie na zamietnutie rezervácií
     * a dôvod zamietnutia vo formáte JSON.
     */
    public function rejectReservation(
        string $type,
        string $id
    ): void {
        if (!AccessGuard::requirePermission(
            $this->accountRepository,
            'reservations:reject'
        )) {
            return;
        }

        $managerId = Auth::id();

        try {
            $reservationId = $this->validateDecisionTarget(
                $type,
                $id
            );

            $contentType = strtolower(trim(explode(
                ';',
                $_SERVER['CONTENT_TYPE'] ?? ''
            )[0]));

            if ($contentType !== 'application/json') {
                Response::error(
                    'UNSUPPORTED_MEDIA_TYPE',
                    'Pozadovany format je application/json.',
                    415
                );

                return;
            }

            $data = json_decode(
                file_get_contents('php://input'),
                true
            );

            if (!is_array($data) ||
                !isset($data['reason']) ||
                !is_string($data['reason'])
            ) {
                throw new InvalidArgumentException(
                    'Dovod zamietnutia je povinny.'
                );
            }

            if ($type === 'space') {
                $this->service->rejectSpaceReservation(
                    $managerId,
                    $reservationId,
                    $data['reason']
                );
            } else {
                $this->service->rejectEquipmentReservation(
                    $managerId,
                    $reservationId,
                    $data['reason']
                );
            }

            header('Cache-Control: no-store');

            Response::json([
                'data' => [
                    'id' => $reservationId,
                    'type' => $type,
                    'status' => 'rejected'
                ]
            ]);
        } catch (InvalidArgumentException $e) {
            Response::error(
                'INVALID_INPUT',
                $e->getMessage(),
                400
            );
        }
    }
}