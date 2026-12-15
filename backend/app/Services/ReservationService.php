<?php
declare(strict_types=1);

namespace App\Services;

use PDO;
use App\Repositories\ReservationRepository;
use InvalidArgumentException;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use Throwable;
use PDOException;

/**
 * Zabezpečuje aplikačnú logiku rezervovania
 * priestorov a vybavenia.
 *
 * Zodpovedá za validáciu údajov, kontrolu pravidiel
 * rezervovania a riadenie databázových transakcií.
 */
final class ReservationService
{
    /**
     * Inicializuje službu s databázovým spojením
     * a repository pre rezervácie.
     */
    public function __construct(
        private readonly PDO $pdo,
        private readonly ReservationRepository $repository
    ) {

    }

    /**
     * Zopakuje transaktnú operáciu pri databázovom deadlocku.
     *
     * Pri ostatných chybách výnimku okamžite posunie ďalej,
     * Maximálny počet pokusov zahŕňa aj prvé vykonanie operácie.
     */
    private function executeWithDeadlockRetry(
        callable $operation
    ): void {
        $maxAttempts = 3;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $operation();
                return;
            } catch (PDOException $e) {
                $isDeadlock =
                    (int) ($e->errorInfo[1] ?? 0) === 1213;

                if (!$isDeadlock || $attempt === $maxAttempts) {
                    throw $e;
                }

                // Krátke náhodné čakanie pred ďalším pokusom.
                usleep(random_int(50000, 150000));
            }
        }
    }

    /**
     * Overí a upraví účel rezervácie.
     *
     * Odstráni nadbytočné medzery na začiatku
     * a na konci textu a skontroluje jeho dĺžku.
     */
    private function validatePurpose(string $purpose): string
    {
        $purpose = trim($purpose);

        if ($purpose === '') {
            throw new InvalidArgumentException(
                'Účel rezervácie nesmie byť prázdny.'
            );
        }

        if (mb_strlen($purpose, 'UTF-8') > 200) {
            throw new InvalidArgumentException(
                'Účel rezervácie môže obsahovať maximálne 200 znakov.'
            );
        }

        return $purpose;
    }

    /**
     * Overí platnosť dátumu a času rezervácie.
     *
     * Očakáva formát Y-m-d H:i:s a používa
     * časové pásmo Europe/Bratislava.
     */
    private function parseDateTime(string $value): DateTimeImmutable
    {
        $timezone = new DateTimeZone('Europe/Bratislava');

        $dateTime = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i:s',
            $value,
            $timezone
        );

        if (
            $dateTime === false ||
            $dateTime->format('Y-m-d H:i:s') !== $value
        ) {
            throw new InvalidArgumentException(
                'Neplatný dátum alebo čas rezervácie.'
            );
        }

        return $dateTime;
    }

    /**
     * Overí platnosť časového intervalu rezervácie.
     *
     * Začiatok rezervácie musí byť skorší ako jej koniec.
     * Vracia začiatok a koniec ako objekty DateTimeImmutable.
     */
    private function validateInterval(
        string $start,
        string $end
    ): array {
        $startDateTime = $this->parseDateTime($start);
        $endDateTime = $this->parseDateTime($end);

        if ($startDateTime >= $endDateTime) {
            throw new InvalidArgumentException(
                'Začiatok rezervácie musí byť skorší ako jej koniec.'
            );
        }

        return [$startDateTime, $endDateTime];
    }

    /**
     * Získa otváracie hodiny priestoru pre zadaný deň.
     *
     * Podľa dátumu vyberie príslušný stĺpec
     * s otváracími hodinami z údajov priestoru.
     */
    private function getOpeningHours(
        array $space,
        DateTimeImmutable $date
    ): string {
        $days = [
            1 => 'pondelok',
            2 => 'utorok',
            3 => 'streda',
            4 => 'stvrtok',
            5 => 'piatok',
            6 => 'sobota',
            7 => 'nedela',
        ];

        $day = $days[(int) $date->format('N')];

        return $space[$day];
    }

    /**
     * Overí začiatok a koniec rezervácie
     * podľa otváracích hodín príslušných dní.
     *
     * Podporuje jednodňové aj viacdňové rezervácie
     */
    private function validateOpeningHours(
        array $space,
        DateTimeImmutable $start,
        DateTimeImmutable $end
    ): void {
        $this->validateTimeWithinOpeningHours($space, $start);
        $this->validateTimeWithinOpeningHours($space, $end);
    }

    /**
     * Overí, či zadaný dátum a čas patrí
     * do otváracích hodín príslušného dňa.
     */
    private function validateTimeWithinOpeningHours(
        array $space,
        DateTimeImmutable $dateTime
    ): void {
        $openingHours = $this->getOpeningHours(
            $space,
            $dateTime
        );

        if ($openingHours === 'zatvorene') {
            throw new InvalidArgumentException(
                'Priestor je v požadovaný deň zatvorený.'
            );
        }

        if (!preg_match(
            '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]-(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',
            $openingHours
        )) {
            throw new RuntimeException(
                'Neplatný formát otváracích hodín priestoru.'
            );
        }

        [$opening, $closing] = explode('-', $openingHours);

        $date = $dateTime->format('Y-m-d');

        $openingTime = $this->parseDateTime(
            $date . ' ' . $opening . ':00'
        );

        $closingTime = $this->parseDateTime(
            $date . ' ' . $closing . ':00'
        );

        if ($openingTime >= $closingTime) {
            throw new RuntimeException(
                'Neplatný interval otváracích hodín priestoru.'
            );
        }

        if ($dateTime < $openingTime || $dateTime > $closingTime) {
            throw new InvalidArgumentException(
                'Čas rezervácie je mimo otváracích hodín priestoru.'
            );
        }
    }

    /**
     * Overí zoznam identifikátorov rezervovaných priestorov.
     *
     * Zoznam musí obsahovať aspoň jeden priestor.
     * Identifikátory musia byť kladné celé čísla
     * a nesmú sa opakovať.
     */
    private function validateSpaceIds(array $spaceIds): void
    {
        if ($spaceIds === []) {
            throw new InvalidArgumentException(
                'Rezervácia musí obsahovať aspoň jeden priestor.'
            );
        }

        foreach ($spaceIds as $spaceId) {
            if (!is_int($spaceId) || $spaceId <= 0) {
                throw new InvalidArgumentException(
                    'ID priestoru musí byť kladné celé číslo.'
                );
            }
        }

        if (count($spaceIds) !== count(array_unique($spaceIds))) {
            throw new InvalidArgumentException(
                'Priestory sa v rezervácii nesmú opakovať.'
            );
        }
    }

    /**
    * Načíta rezervované priestory a overí,
    * či existujú a patria pod rovnakého správcu.
    *
    * Priestory sa uzamykajú v poradí podľa ID,
    * aby sa znížilo riziko vzájomného zablokovania
    * súbežne vykonávaných transakcií (deadlock).
    * Metóda vyžaduje aktívnu databázovú transakciu.
    *
    * Vracia pole údajov o rezervovaných priestoroch.
    */
    private function validateSpaces(array $spaceIds): array
    {
        $spaces = [];
        $managerId = null;

        sort($spaceIds, SORT_NUMERIC);

        foreach ($spaceIds as $spaceId) {
            $space = $this->repository->findSpaceById($spaceId, true);

            if ($space === null) {
                throw new InvalidArgumentException(
                    'Priestor s ID ' . $spaceId . ' neexistuje.'
                );
            }

            $currentManagerId = (int) $space['spravca_osoba_id'];

            if ($managerId === null) {
                $managerId = $currentManagerId;
            } elseif ($managerId !== $currentManagerId) {
                throw new InvalidArgumentException(
                    'Všetky priestory v jednej rezervácii '
                    . 'musia patriť pod rovnakého správcu.'
                );
            }

            $spaces[] = $space;
        }

        return $spaces;
    }

    /**
     * Vytvorí rezerváciu jedného alebo viacerých priestorov.
     *
     * Overí vstupné údaje, existenciu priestorov,
     * príslušnosť k rovnakému správcovi, otváracie
     * hodiny a časové kolízie.
     *
     * Hlavný záznam a položky uloží v jednej transakcii.
     * Vracia identifikátor vytvorenej rezervácie.
     */
    public function createSpaceReservation(
        int $personId,
        array $spaceIds,
        string $purpose,
        string $start,
        string $end
    ): int {
        $purpose = $this->validatePurpose($purpose);

        [$startDateTime, $endDateTime] =
            $this->validateInterval($start, $end);

        $this->validateSpaceIds($spaceIds);

        $this->pdo->beginTransaction();

        try {
            $spaces = $this->validateSpaces($spaceIds);

            foreach ($spaces as $space) {
                $this->validateOpeningHours(
                    $space,
                    $startDateTime,
                    $endDateTime
                );

                if ($this->repository->hasSpaceConflict(
                    (int) $space['priestor_id'],
                    $start,
                    $end
                )) {
                    throw new InvalidArgumentException(
                        'Priestor ' . $space['nazov']
                        . ' je v požadovanom čase rezervovaný.'
                    );
                }
            }

            $reservationId =
                $this->repository->createSpaceReservation(
                    $personId,
                    $purpose,
                    $start,
                    $end
                );

            $order = 1;

            foreach ($spaceIds as $spaceId) {
                $this->repository->addSpaceReservationItem(
                    $reservationId,
                    $spaceId,
                    $order
                );

                $order++;
            }

            $this->pdo->commit();

            return $reservationId;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Overí zoznam položiek rezervácie vybavenia.
     *
     * Rezervácia musí obsahovať aspoň jednu položku.
     * Identifikátory a množstvá musia byť kladné
     * celé čísla a vybavenie sa nesmie opakovať.
     */
    private function validateEquipmentItems(array $items): void
    {
        if ($items === [] || !array_is_list($items)) {
            throw new InvalidArgumentException(
                'Rezervácia musí obsahovať zoznam vybavenia '
                . 's aspoň jednou položkou.'
            );
        }

        $equipmentIds = [];

        foreach ($items as $item) {
            if (
                !is_array($item) ||
                !isset($item['equipmentId'], $item['quantity'])
            ) {
                throw new InvalidArgumentException(
                    'Neplatná položka rezervácie vybavenia.'
                );
            }

            $equipmentId = $item['equipmentId'];
            $quantity = $item['quantity'];

            if (!is_int($equipmentId) || $equipmentId <= 0) {
                throw new InvalidArgumentException(
                    'ID vybavenia musí byť kladné celé číslo.'
                );
            }

            if (!is_int($quantity) || $quantity <= 0) {
                throw new InvalidArgumentException(
                    'Množstvo vybavenia musí byť kladné celé číslo.'
                );
            }

            if (isset($equipmentIds[$equipmentId])) {
                throw new InvalidArgumentException(
                    'Vybavenie sa v rezervácii nesmie opakovať.'
                );
            }

            $equipmentIds[$equipmentId] = true;
        }
    }

    /**
     * Načíta rezervované vybavenie a overí,
     * či existuje a patrí pod rovnakého správcu.
     *
     * Záznamy sa uzamykajú v poradí podľa ID,
     * aby sa znížilo riziko vzájomného zablokovania
     * súbežne vykonávaných transakcií.
     *
     * Metóda vyžaduje aktívnu databázovú transakciu.
     * Vracia údaje o vybavení vrátane požadovaného množstva.
     */
    private function validateEquipment(array $items): array
    {
        $equipmentList = [];
        $managerId = null;

        usort(
            $items,
            static fn(array $a, array $b): int =>
                $a['equipmentId'] <=> $b['equipmentId']
        );

        foreach ($items as $item) {
            $equipmentId = $item['equipmentId'];

            $equipment = $this->repository
                ->findEquipmentById($equipmentId, true);

            if ($equipment === null) {
                throw new InvalidArgumentException(
                    'Vybavenie s ID ' . $equipmentId
                    . ' neexistuje.'
                );
            }

            $currentManagerId =
                (int) $equipment['spravca_osoba_id'];

            if ($managerId === null) {
                $managerId = $currentManagerId;
            } elseif ($managerId !== $currentManagerId) {
                throw new InvalidArgumentException(
                    'Všetko vybavenie v jednej rezervácii '
                    . 'musí patriť pod rovnakého správcu.'
                );
            }

            $equipment['requestedQuantity'] = $item['quantity'];

            $equipmentList[] = $equipment;
        }

        return $equipmentList;
    }

    /**
     * Vypočíta maximálne súčasne rezervované množstvo
     * vybavenia v požadovanom časovom intervale.
     *
     * Používa algoritmus Sweep Line, ktorý spracúva
     * začiatky a konce rezervácií ako časové udalosti.
     *
     * Existujúce rezervácie sa orežú na hranice
     * požadovaného časového intervalu.
     */
    private function calculatePeakReservedQuantity(
        array $reservations,
        string $start,
        string $end
    ): int {
        $events = [];

        foreach ($reservations as $reservation) {
            $reservationStart = max(
                $start,
                $reservation['datum_cas_zaciatku']
            );

            $reservationEnd = min(
                $end,
                $reservation['datum_cas_konca']
            );

            if ($reservationStart >= $reservationEnd) {
                continue;
            }

            $quantity =
                (int) $reservation['rezervovane_mnozstvo'];

            $events[$reservationStart] =
                ($events[$reservationStart] ?? 0) + $quantity;

            $events[$reservationEnd] =
                ($events[$reservationEnd] ?? 0) - $quantity;
        }

        ksort($events, SORT_STRING);

        $currentQuantity = 0;
        $peakQuantity = 0;

        foreach ($events as $change) {
            $currentQuantity += $change;

            $peakQuantity = max(
                $peakQuantity,
                $currentQuantity
            );
        }

        return $peakQuantity;
    }

    /**
     * Overí dostupnosť požadovaného množstva vybavenia
     * v zadanom časovom intervale.
     *
     * Zohľadňuje celkové množstvo, poškodené kusy
     * a maximálne súčasne rezervované množstvo
     * zo schválených rezervácií.
     */
    private function validateEquipmentAvailability(
        array $equipment,
        string $start,
        string $end
    ): void {
        $equipmentId = (int) $equipment['vybavenie_id'];

        $totalQuantity =
            (int) $equipment['celkove_mnozstvo'];

        $damagedQuantity =
            (int) $equipment['poskodene_mnozstvo'];

        $requestedQuantity =
            $equipment['requestedQuantity'];

        $reservations = $this->repository
            ->findOverlappingEquipmentReservations(
                $equipmentId,
                $start,
                $end
            );

        $peakReservedQuantity =
            $this->calculatePeakReservedQuantity(
                $reservations,
                $start,
                $end
            );

        $availableQuantity = max(
            0,
            $totalQuantity
                - $damagedQuantity
                - $peakReservedQuantity
        );

        if ($requestedQuantity > $availableQuantity) {
            throw new InvalidArgumentException(
                'Vybavenie ' . $equipment['nazov']
                . ' nie je dostupné v požadovanom množstve.'
                . ' Dostupné množstvo: '
                . $availableQuantity . ' ks.'
            );
        }
    }

    /**
     * Vytvorí rezerváciu jednej alebo viacerých
     * položiek vybavenia.
     *
     * Overí vstupné údaje, existenciu vybavenia,
     * príslušnosť k rovnakému správcovi a dostupnosť
     * požadovaného množstva v zadanom intervale.
     *
     * Hlavný záznam a položky uloží v jednej transakcii.
     * Vracia identifikátor vytvorenej rezervácie.
     */
    public function createEquipmentReservation(
        int $personId,
        array $items,
        string $purpose,
        string $start,
        string $end
    ): int {
        $purpose = $this->validatePurpose($purpose);

        $this->validateInterval($start, $end);

        $this->validateEquipmentItems($items);

        $this->pdo->beginTransaction();

        try {
            $equipmentList = $this->validateEquipment($items);

            foreach ($equipmentList as $equipment) {
                $this->validateEquipmentAvailability(
                    $equipment,
                    $start,
                    $end
                );
            }

            $reservationId =
                $this->repository->createEquipmentReservation(
                    $personId,
                    $purpose,
                    $start,
                    $end
                );

            $order = 1;

            foreach ($items as $item) {
                $this->repository->addEquipmentReservationItem(
                    $reservationId,
                    $item['equipmentId'],
                    $order,
                    $item['quantity']
                );

                $order++;
            }

            $this->pdo->commit();

            return $reservationId;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Overí platnosť databázového stavu rezervácie
     * používaného aj v API.
     */
    private function mapReservationStatus(string $status): string
    {
        return match ($status) {
            'pending', 'approved', 'rejected', 'cancelled' => $status,
            default => throw new RuntimeException(
                'Neznámy stav rezervácie: ' . $status
            )
        };
    }

    /**
     * Zoskupí databázové riadky podľa identifikátora
     * rezervácie a vytvorí jednotnú štruktúru pre API.
     *
     * Každá rezervácia obsahuje hlavičku a zoznam
     * rezervovaných priestorov alebo vybavenia.
     */
    private function groupReservations(
        array $rows,
        string $type
    ): array {
        $reservations = [];

        foreach ($rows as $row) {
            $id = (int) $row['reservation_id'];

            if (!isset($reservations[$id])) {
                $reservations[$id] = [
                    'id' => $id,
                    'type' => $type,
                    'purpose' => $row['ucel'],
                    'status' => $this->mapReservationStatus(
                        $row['stav']
                    ),
                    'start' => $row['datum_cas_zaciatku'],
                    'end' => $row['datum_cas_konca'],
                    'createdAt' => $row['datum_vytvorenia'],
                    'decidedAt' => $row['datum_rozhodnutia'],
                    'reason' => $row['dovod_zamietnutia_zrusenia'],
                    'items' => []
                ];

                if (isset($row['person_id'])) {
                    $reservations[$id]['requester'] = [
                        'id' => (int) $row['person_id'],
                        'firstName' => $row['first_name'],
                        'lastName' => $row['last_name']
                    ];
                }
            }

            $reservations[$id]['items'][] = [
                'resourceId' => (int) $row['resource_id'],
                'name' => $row['resource_name'],
                'quantity' => (int) $row['quantity'],
                'order' => (int) $row['poradie']
            ];
        }

        return array_values($reservations);
    }

    /**
     * Načíta všetky vlastné rezervácie používateľa.
     *
     * Spojí rezervácie priestorov a vybavenia
     * do jedného zoznamu zoradeného od najnovších
     * podľa dátumu vytvorenia.
     */
    public function getOwnReservations(int $personId): array
    {
        $spaceRows = $this->repository
            ->findSpaceReservationsByPersonId($personId);

        $equipmentRows = $this->repository
            ->findEquipmentReservationsByPersonId($personId);

        $spaces = $this->groupReservations(
            $spaceRows,
            'space'
        );

        $equipment = $this->groupReservations(
            $equipmentRows,
            'equipment'
        );

        $reservations = array_merge($spaces, $equipment);

        usort(
            $reservations,
            static fn(array $a, array $b): int =>
                strcmp($b['createdAt'], $a['createdAt'])
                ?: strcmp($a['type'], $b['type'])
                ?: ($b['id'] <=> $a['id'])
        );

        return $reservations;
    }

    /**
     * Overí a upraví dôvod zrušenia rezervácie.
     *
     * Dôvod nesmie byť prázdny a jeho maximálna
     * dĺžka je 500 znakov.
     */
    private function validateCancellationReason(
        string $reason
    ): string {
        $reason = trim($reason);

        if ($reason === '') {
            throw new InvalidArgumentException(
                'Dôvod zrušenia rezervácie nesmie byť prázdny.'
            );
        }

        if (mb_strlen($reason, 'UTF-8') > 500) {
            throw new InvalidArgumentException(
                'Dôvod zrušenia môže obsahovať maximálne 500 znakov.'
            );
        }

        return $reason;
    }

    /**
     * Overí, či používateľ môže zrušiť rezerváciu.
     *
     * Kontroluje existenciu, vlastníctvo, aktuálny
     * stav a čas začiatku rezervácie.
     */
    private function validateReservationCancellation(
        ?array $reservation,
        int $personId
    ): void {
        if (
            $reservation === null ||
            (int) $reservation['person_id'] !== $personId
        ) {
            throw new InvalidArgumentException(
                'Rezervácia neexistuje alebo vám nepatrí.'
            );
        }

        if (!in_array(
            $reservation['stav'],
            ['pending', 'approved'],
            true
        )) {
            throw new InvalidArgumentException(
                'Rezerváciu v aktuálnom stave nie je možné zrušiť.'
            );
        }

        $start = $this->parseDateTime(
            $reservation['datum_cas_zaciatku']
        );

        $now = new DateTimeImmutable(
            'now',
            new DateTimeZone('Europe/Bratislava')
        );

        if ($start <= $now) {
            throw new InvalidArgumentException(
                'Rezerváciu, ktorá už začala, nie je možné zrušiť.'
            );
        }
    }

    /**
     * Zruší vlastnú rezerváciu priestorov.
     *
     * Overí vstupné údaje, uzamkne rezerváciu,
     * skontroluje oprávnenosť zrušenia a aktualizuje
     * jej stav v rámci databázovej transakcie.
     */
    public function cancelSpaceReservation(
        int $personId,
        int $reservationId,
        string $reason
    ): void {
        if ($reservationId <= 0) {
            throw new InvalidArgumentException(
                'ID rezervácie musí byť kladné celé číslo.'
            );
        }

        $reason = $this->validateCancellationReason($reason);

        $this->pdo->beginTransaction();

        try {
            $reservation = $this->repository
                ->findSpaceReservationById($reservationId, true);

            $this->validateReservationCancellation(
                $reservation,
                $personId
            );

            if (!$this->repository->cancelSpaceReservation(
                $reservationId,
                $personId,
                $reason
            )) {
                throw new InvalidArgumentException(
                    'Rezerváciu už nie je možné zrušiť.'
                );
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Zruší vlastnú rezerváciu vybavenia.
     *
     * Overí vstupné údaje, uzamkne rezerváciu,
     * skontroluje oprávnenosť zrušenia a aktualizuje
     * jej stav v rámci databázovej transakcie.
     */
    public function cancelEquipmentReservation(
        int $personId,
        int $reservationId,
        string $reason
    ): void {
        if ($reservationId <= 0) {
            throw new InvalidArgumentException(
                'ID rezervácie musí byť kladné celé číslo.'
            );
        }

        $reason = $this->validateCancellationReason($reason);

        $this->pdo->beginTransaction();

        try {
            $reservation = $this->repository
                ->findEquipmentReservationById($reservationId, true);

            $this->validateReservationCancellation(
                $reservation,
                $personId
            );

            if (!$this->repository->cancelEquipmentReservation(
                $reservationId,
                $personId,
                $reason
            )) {
                throw new InvalidArgumentException(
                    'Rezerváciu už nie je možné zrušiť.'
                );
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Načíta rezervácie pridelené konkrétnemu správcovi.
     *
     * Spojí rezervácie priestorov a vybavenia
     * vrátane údajov o žiadateľoch a položkách.
     *
     * Výsledok zoradí od najnovších rezervácií
     * podľa dátumu ich vytvorenia.
     */
    public function getAssignedReservations(
        int $managerId
    ): array {
        $spaceRows = $this->repository
            ->findSpaceReservationsByManagerId($managerId);

        $equipmentRows = $this->repository
            ->findEquipmentReservationsByManagerId($managerId);

        $spaces = $this->groupReservations(
            $spaceRows,
            'space'
        );

        $equipment = $this->groupReservations(
            $equipmentRows,
            'equipment'
        );

        $reservations = array_merge($spaces, $equipment);

        usort(
            $reservations,
            static fn(array $a, array $b): int =>
                strcmp($b['createdAt'], $a['createdAt'])
                ?: strcmp($a['type'], $b['type'])
                ?: ($b['id'] <=> $a['id'])
        );

        return $reservations;
    }

    /**
     * Overí existenciu rezervácie a jej aktuálny stav.
     *
     * Rozhodnúť možno iba o rezervácii,
     * ktorá ešte čaká na schválenie.
     */
    private function validateReservationDecision(
        ?array $reservation
    ): void {
        if ($reservation === null) {
            throw new InvalidArgumentException(
                'Rezervacia neexistuje alebo k nej nemate pristup.'
            );
        }

        if ($reservation['stav'] !== 'pending') {
            throw new InvalidArgumentException(
                'O tejto rezervacii uz bolo rozhodnute.'
            );
        }
    }

    /**
     * Overí, či všetky rezervované zdroje
     * patria aktuálne prihlásenému správcovi.
     */
    private function validateAssignedResources(
        array $resources,
        int $managerId
    ): void {
        if ($resources === []) {
            throw new InvalidArgumentException(
                'Rezervacia neobsahuje ziadne polozky.'
            );
        }

        foreach ($resources as $resource) {
            if ((int) $resource['spravca_osoba_id'] !== $managerId) {
                throw new InvalidArgumentException(
                    'Rezervacia neexistuje alebo k nej nemate pristup.'
                );
            }
        }
    }

    /**
     * Overí a upraví dôvod zamietnutia rezervácie.
     */
    private function validateRejectionReason(
        string $reason
    ): string {
        $reason = trim($reason);

        if ($reason === '') {
            throw new InvalidArgumentException(
                'Dovod zamietnutia je povinny.'
            );
        }

        if (mb_strlen($reason, 'UTF-8') > 500) {
            throw new InvalidArgumentException(
                'Dovod zamietnutia moze mat najviac 500 znakov.'
            );
        }

        return $reason;
    }

    /**
     * Overí, či rezervácia ešte nezačala.
     *
     * Schválenie rezervácie po jej začiatku
     * nie je povolené.
     */
    private function validateApprovalTime(
        array $reservation
    ): void {
        $start = $this->parseDateTime(
            $reservation['datum_cas_zaciatku']
        );

        $now = new DateTimeImmutable(
            'now',
            new DateTimeZone('Europe/Bratislava')
        );

        if ($start <= $now) {
            throw new InvalidArgumentException(
                'Nie je mozne schvalit rezervaciu, ktora uz zacala.'
            );
        }
    }

    /**
     * Spracuje rozhodnutie správcu o rezervácii priestorov.
     *
     * Uzamkne rezerváciu, jej položky a zdroje.
     * Overí príslušnosť zdrojov správcovi a pri schválení
     * opätovne skontroluje dostupnosť a otváracie hodiny.
     */
    private function decideSpaceReservation(
        int $managerId,
        int $reservationId,
        bool $approved,
        ?string $reason = null
    ): void {
        if ($reservationId <= 0) {
            throw new InvalidArgumentException(
                'Neplatny identifikator rezervacie.'
            );
        }

        if (!$approved) {
            $reason = $this->validateRejectionReason(
                $reason ?? ''
            );
        }

        $this->pdo->beginTransaction();

        try {
            $reservation = $this->repository
                ->findSpaceReservationById(
                    $reservationId, true
                );

            if ($reservation === null) {
                $this->validateReservationDecision(null);
            }

            $items = $this->repository
                ->findSpaceReservationItems(
                    $reservationId, true
                );

            $spaceIds = array_map(
                'intval',
                array_column($items, 'resource_id')
            );

            $this->validateSpaceIds($spaceIds);

            $spaces = $this->validateSpaces($spaceIds);

            $this->validateAssignedResources(
                $spaces, $managerId
            );

            $this->validateReservationDecision(
                $reservation
            );

            if ($approved) {
                $this->validateApprovalTime($reservation);

                $start = $reservation['datum_cas_zaciatku'];
                $end = $reservation['datum_cas_konca'];

                [$startDate, $endDate] =
                    $this->validateInterval($start, $end);

                foreach ($spaces as $space) {
                    $this->validateOpeningHours(
                        $space,
                        $startDate,
                        $endDate
                    );

                    if ($this->repository->hasSpaceConflict(
                        (int) $space['priestor_id'],
                        $start,
                        $end
                    )) {
                        throw new InvalidArgumentException(
                            'Priestor nie je v pozadovanom termine dostupny.'
                        );
                    }
                }
            }

            $updated = $this->repository
                ->decideSpaceReservation(
                    $reservationId,
                    $managerId,
                    $approved,
                    $reason
                );

            if (!$updated) {
                throw new InvalidArgumentException(
                    'Rozhodnutie o rezervacii sa nepodarilo ulozit.'
                );
            }

            $this->pdo->commit();

        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Schváli rezerváciu priestorov pridelenú správcovi.
     */
    public function approveSpaceReservation(
        int $managerId,
        int $reservationId
    ): void {
        $this->executeWithDeadlockRetry(
            fn() => $this->decideSpaceReservation(
                $managerId,
                $reservationId,
                true
            )
        );
    }

    /**
     * Zamietne rezerváciu priestorov pridelenú správcovi
     * a uloží dôvod zamietnutia.
     */
    public function rejectSpaceReservation(
        int $managerId,
        int $reservationId,
        string $reason
    ): void {
        $this->executeWithDeadlockRetry(
            fn() => $this->decideSpaceReservation(
                $managerId,
                $reservationId,
                false,
                $reason
            )
        );
    }

    /**
     * Spracuje rozhodnutie správcu o rezervácii vybavenia.
     *
     * Uzamkne rezerváciu, jej položky a vybavenie.
     * Overí príslušnosť vybavenia správcovi a pri schválení
     * opätovne skontroluje dostupné množstvo.
     */
    private function decideEquipmentReservation(
        int $managerId,
        int $reservationId,
        bool $approved,
        ?string $reason = null
    ): void {
        if ($reservationId <= 0) {
            throw new InvalidArgumentException(
                'Neplatny identifikator rezervacie.'
            );
        }

        if (!$approved) {
            $reason = $this->validateRejectionReason(
                $reason ?? ''
            );
        }

        $this->pdo->beginTransaction();

        try {
            $reservation = $this->repository
                ->findEquipmentReservationById(
                    $reservationId, true
                );

            if ($reservation === null) {
                $this->validateReservationDecision(null);
            }

            $rows = $this->repository
                ->findEquipmentReservationItems(
                    $reservationId, true
                );

            $items = [];

            foreach ($rows as $row) {
                $items[] = [
                    'equipmentId' => (int) $row['resource_id'],
                    'quantity' => (int) $row['quantity']
                ];
            }

            $this->validateEquipmentItems($items);

            $equipment = $this->validateEquipment($items);

            $this->validateAssignedResources(
                $equipment, $managerId
            );

            $this->validateReservationDecision(
                $reservation
            );

            if ($approved) {
                $this->validateApprovalTime($reservation);

                $start = $reservation['datum_cas_zaciatku'];
                $end = $reservation['datum_cas_konca'];

                $this->validateInterval($start, $end);

                foreach ($equipment as $resource) {
                    $this->validateEquipmentAvailability(
                        $resource,
                        $start,
                        $end
                    );
                }
            }

            $updated = $this->repository
                ->decideEquipmentReservation(
                    $reservationId,
                    $managerId,
                    $approved,
                    $reason
                );

            if (!$updated) {
                throw new InvalidArgumentException(
                    'Rozhodnutie o rezervacii sa nepodarilo ulozit.'
                );
            }

            $this->pdo->commit();

        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Schváli rezerváciu vybavenia pridelenú správcovi.
     */
    public function approveEquipmentReservation(
        int $managerId,
        int $reservationId
    ): void {
        $this->executeWithDeadlockRetry(
            fn() => $this->decideEquipmentReservation(
                $managerId,
                $reservationId,
                true
            )
        );
    }

    /**
     * Zamietne rezerváciu vybavenia pridelenú správcovi
     * a uloží dôvod zamietnutia.
     */
    public function rejectEquipmentReservation(
        int $managerId,
        int $reservationId,
        string $reason
    ): void {
        $this->executeWithDeadlockRetry(
            fn() => $this->decideEquipmentReservation(
                $managerId,
                $reservationId,
                false,
                $reason
            )
        );
    }
}