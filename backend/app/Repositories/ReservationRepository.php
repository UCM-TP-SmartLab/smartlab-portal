<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * Zabezpečuje databázové operácie súvisiace
 * s rezerváciami priestorov a vybavenia.
 */
final class ReservationRepository
{
    /**
     * Inicializuje repository s existujúcim
     * databázovým spojením.
     */
    public function __construct(
        private readonly PDO $pdo
    ) {

    }

    /**
    * Vyhľadá priestor podľa jeho identifikátora.
    *
    * Vracia údaje potrebné na kontrolu rezervácie,
    * vrátane správcu, kapacity a otváracích hodín.
    * Ak priestor neexistuje, vráti null.
    *
    * Pri nastavení $forUpdate na true uzamkne nájdený
    * záznam do ukončenia aktívnej databázovej transakcie.
    */
    public function findSpaceById(
        int $id,
        bool $forUpdate = false
    ): ?array
    {
        $sql = 'SELECT
                    priestor_id,
                    nazov,
                    kapacita,
                    spravca_osoba_id,
                    pondelok,
                    utorok,
                    streda,
                    stvrtok,
                    piatok,
                    sobota,
                    nedela
                FROM priestor
                WHERE priestor_id = :id';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        $space = $stmt->fetch();

        return $space === false ? null : $space;
    }

    /**
     * Overí existenciu časovej kolízie so schválenou
     * rezerváciou konkrétneho priestoru.
     *
     * Bezprostredne nadväzujúce rezervácie
     * sa nepovažujú za kolíziu.
     */
    public function hasSpaceConflict(
        int $spaceId,
        string $start,
        string $end
    ): bool {
        $sql = 'SELECT EXISTS (
                    SELECT 1
                    FROM rezervacia_priestoru r
                    INNER JOIN polozka_rezervacie_priestoru p
                        ON p.rezervacia_priestoru_rezervacia_priestoru_id
                        = r.rezervacia_priestoru_id
                    WHERE p.priestor_priestor_id = :spaceId
                        AND r.stav = :status
                        AND r.datum_cas_zaciatku < :end
                        AND r.datum_cas_konca > :start
                    )';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'spaceId' => $spaceId,
            'status' => 'approved',
            'start' => $start,
            'end' => $end
        ]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Vytvorí novú rezerváciu priestoru čakajúcu
     * na schválenie správcom.
     *
     * Vracia identifikátor vytvorenej rezervácie.
     * Položky rezervácie sa ukladajú samostatne
     * v rámci rovnakej databázovej transakcie
     */
    public function createSpaceReservation(
        int $personId,
        string $purpose,
        string $start,
        string $end
    ): int {
        $sql = 'INSERT INTO rezervacia_priestoru (
                    ucel,
                    datum_cas_zaciatku,
                    datum_cas_konca,
                    stav,
                    datum_vytvorenia,
                    osoba_osoba_id
                ) VALUES (
                    :purpose,
                    :start,
                    :end,
                    :status,
                    NOW(),
                    :personId
                )';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'purpose' => $purpose,
            'start' => $start,
            'end' => $end,
            'status' => 'pending',
            'personId' => $personId
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Pridá priestor ako položku existujúcej rezervácie.
     *
     * Poradie určuje pozíciu priestoru v rámci rezervácie.
     * Metóda sa používa v rovnakej databázovej transakcii
     * ako vytvorenie hlavného záznamu rezervácie.
     */
    public function addSpaceReservationItem(
        int $reservationId,
        int $spaceId,
        int $order
    ): void {
        $sql = 'INSERT INTO polozka_rezervacie_priestoru(
                    rezervacia_priestoru_rezervacia_priestoru_id,
                    priestor_priestor_id,
                    poradie
                ) VALUES (
                    :reservationId,
                    :spaceId,
                    :itemOrder
                )';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'reservationId' => $reservationId,
            'spaceId' => $spaceId,
            'itemOrder' => $order
        ]);
    }

    /**
     * Vyhľadá vybavenie podľa jeho identifikátora.
     *
     * Vracia údaje potrebné na kontrolu rezervácie,
     * vrátane správcu, celkového a poškodeného množstva.
     * Ak vybavenie neexistuje, vráti null.
     *
     * Pri nastavení $forUpdate na true uzamkne nájdený
     * záznam do ukončenia aktívnej databázovej transakcie.
     */
    public function findEquipmentById(
        int $id,
        bool $forUpdate = false
    ): ?array {
        $sql = 'SELECT
                    vybavenie_id,
                    nazov,
                    spravca_osoba_id,
                    celkove_mnozstvo,
                    poskodene_mnozstvo
                FROM vybavenie
                WHERE vybavenie_id = :id';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        $equipment = $stmt->fetch();

        return $equipment === false ? null : $equipment;
    }

    /**
     * Vyhľadá schválené rezervácie vybavenia,
     * ktoré sa prekrývajú s požadovaným intervalom.
     *
     * Vracia čas začiatku, čas konca a rezervované
     * množstvo každej prekrývajúcej sa rezervácie.
     *
     * Bezprostredne nadväzujúce rezervácie
     * sa nepovažujú za časový prekryv.
     */
    public function findOverlappingEquipmentReservations(
        int $equipmentId,
        string $start,
        string $end
    ): array {
        $sql = 'SELECT
                    r.datum_cas_zaciatku,
                    r.datum_cas_konca,
                    p.rezervovane_mnozstvo
                FROM rezervacia_vybavenia r
                INNER JOIN polozka_rezervacie_vybavenia p
                    ON p.rezervacia_vybavenia_rezervacia_vybavenia_id
                    = r.rezervacia_vybavenia_id
                WHERE p.vybavenie_vybavenie_id = :equipmentId
                    AND r.stav = :status
                    AND r.datum_cas_zaciatku < :end
                    AND r.datum_cas_konca > :start
                ORDER BY r.datum_cas_zaciatku';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'equipmentId' => $equipmentId,
            'status' => 'approved',
            'start' => $start,
            'end' => $end
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Vytvorí novú rezerváciu vybavenia čakajúcu
     * na schválenie správcom.
     *
     * Vracia identifikátor vytvorenej rezervácie.
     * Položky rezervácie sa ukladajú samostatne
     * v rámci rovnakej databázovej transakcie.
     */
    public function createEquipmentReservation(
        int $personId,
        string $purpose,
        string $start,
        string $end
    ): int {
        $sql = 'INSERT INTO rezervacia_vybavenia (
                    ucel,
                    datum_cas_zaciatku,
                    datum_cas_konca,
                    stav,
                    datum_vytvorenia,
                    osoba_osoba_id
                ) VALUES (
                    :purpose,
                    :start,
                    :end,
                    :status,
                    NOW(),
                    :personId
                )';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'purpose' => $purpose,
            'start' => $start,
            'end' => $end,
            'status' => 'pending',
            'personId' => $personId
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Pridá vybavenie ako položku existujúcej rezervácie.
     *
     * Okrem poradia položky ukladá aj požadované
     * množstvo rezervovaného vybavenia.
     *
     * Metóda sa používa v rovnakej databázovej transakcii
     * ako vytvorenie hlavného záznamu rezervácie.
     */
    public function addEquipmentReservationItem(
        int $reservationId,
        int $equipmentId,
        int $order,
        int $quantity
    ): void {
        $sql = 'INSERT INTO polozka_rezervacie_vybavenia (
                    rezervacia_vybavenia_rezervacia_vybavenia_id,
                    vybavenie_vybavenie_id,
                    poradie,
                    rezervovane_mnozstvo
                ) VALUES (
                    :reservationId,
                    :equipmentId,
                    :itemOrder,
                    :quantity
                )';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'reservationId' => $reservationId,
            'equipmentId' => $equipmentId,
            'itemOrder' => $order,
            'quantity' => $quantity
        ]);
    }

    /**
     * Načíta všetky rezervácie priestorov konkrétneho
     * používateľa vrátane rezervovaných priestorov.
     *
     * Výsledok obsahuje jeden riadok pre každú položku
     * rezervácie. Zoskupenie zabezpečuje služba rezervácií.
     */
    public function findSpaceReservationsByPersonId(
        int $personId
    ): array {
        $sql = 'SELECT
                    r.rezervacia_priestoru_id AS reservation_id,
                    r.ucel,
                    r.stav,
                    r.datum_cas_zaciatku,
                    r.datum_cas_konca,
                    r.datum_vytvorenia,
                    r.datum_rozhodnutia,
                    r.dovod_zamietnutia_zrusenia,
                    p.priestor_priestor_id AS resource_id,
                    s.nazov AS resource_name,
                    p.poradie,
                    1 AS quantity
                FROM rezervacia_priestoru r
                INNER JOIN polozka_rezervacie_priestoru p
                    ON p.rezervacia_priestoru_rezervacia_priestoru_id
                    = r.rezervacia_priestoru_id
                INNER JOIN priestor s
                    ON s.priestor_id = p.priestor_priestor_id
                WHERE r.osoba_osoba_id = :personId
                ORDER BY
                    r.datum_vytvorenia DESC,
                    r.rezervacia_priestoru_id DESC,
                    p.poradie ASC';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'personId' => $personId
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Načíta všetky rezervácie vybavenia konkrétneho
     * používateľa vrátane položiek a ich množstva.
     *
     * Výsledok obsahuje jeden riadok pre každú položku
     * rezervácie. Zoskupenie zabezpečuje služba rezervácií.
     */
    public function findEquipmentReservationsByPersonId(
        int $personId
    ): array {
        $sql = 'SELECT
                    r.rezervacia_vybavenia_id AS reservation_id,
                    r.ucel,
                    r.stav,
                    r.datum_cas_zaciatku,
                    r.datum_cas_konca,
                    r.datum_vytvorenia,
                    r.datum_rozhodnutia,
                    r.dovod_zamietnutia_zrusenia,
                    p.vybavenie_vybavenie_id AS resource_id,
                    v.nazov AS resource_name,
                    p.poradie,
                    p.rezervovane_mnozstvo AS quantity
                FROM rezervacia_vybavenia r
                INNER JOIN polozka_rezervacie_vybavenia p
                    ON p.rezervacia_vybavenia_rezervacia_vybavenia_id
                    = r.rezervacia_vybavenia_id
                INNER JOIN vybavenie v
                    ON v.vybavenie_id = p.vybavenie_vybavenie_id
                WHERE r.osoba_osoba_id = :personId
                ORDER BY
                    r.datum_vytvorenia DESC,
                    r.rezervacia_vybavenia_id DESC,
                    p.poradie ASC';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'personId' => $personId
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Vyhľadá hlavný záznam rezervácie priestoru.
     *
     * Vracia vlastníka, aktuálny stav a čas rezervácie.
     * Ak rezervácia neexistuje, vráti null.
     *
     * Voliteľné uzamknutie záznamu zabraňuje súbežnej
     * zmene jeho stavu počas aktívnej transakcie.
     */
    public function findSpaceReservationById(
        int $id,
        bool $forUpdate = false
    ): ?array {
        $sql = 'SELECT
                    rezervacia_priestoru_id AS reservation_id,
                    osoba_osoba_id AS person_id,
                    spravca_osoba_id AS manager_id,
                    stav,
                    datum_cas_zaciatku,
                    datum_cas_konca
                FROM rezervacia_priestoru
                WHERE rezervacia_priestoru_id = :id';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        $reservation = $stmt->fetch();

        return $reservation === false ? null : $reservation;
    }

    /**
     * Vyhľadá hlavný záznam rezervácie vybavenia.
     *
     * Vracia vlastníka, aktuálny stav a čas rezervácie.
     * Ak rezervácia neexistuje, vráti null.
     *
     * Voliteľné uzamknutie záznamu zabraňuje súbežnej
     * zmene jeho stavu počas aktívnej transakcie.
     */
    public function findEquipmentReservationById(
        int $id,
        bool $forUpdate = false
    ): ?array {
        $sql = 'SELECT
                    rezervacia_vybavenia_id AS reservation_id,
                    osoba_osoba_id AS person_id,
                    spravca_osoba_id AS manager_id,
                    stav,
                    datum_cas_zaciatku,
                    datum_cas_konca
                FROM rezervacia_vybavenia
                WHERE rezervacia_vybavenia_id = :id';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        $reservation = $stmt->fetch();

        return $reservation === false ? null : $reservation;
    }

    /**
     * Zruší existujúcu rezerváciu priestoru.
     *
     * Aktualizuje stav, dôvod a čas rozhodnutia.
     * Pôvodný záznam aj jeho položky zostávajú zachované.
     *
     * Vracia informáciu, či bola rezervácia aktualizovaná.
     */
    public function cancelSpaceReservation(
        int $id,
        int $personId,
        string $reason
    ): bool {
        $sql = 'UPDATE rezervacia_priestoru
                SET stav = :status,
                    datum_rozhodnutia = NOW(),
                    dovod_zamietnutia_zrusenia = :reason
                WHERE rezervacia_priestoru_id = :id
                    AND osoba_osoba_id = :personId
                    AND stav IN (:pending, :approved)
                    AND datum_cas_zaciatku > NOW()';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'status' => 'cancelled',
            'reason' => $reason,
            'id' => $id,
            'personId' => $personId,
            'pending' => 'pending',
            'approved' => 'approved'
        ]);

        return $stmt->rowCount() === 1;
    }

    /**
     * Zruší existujúcu rezerváciu vybavenia.
     *
     * Aktualizuje stav, dôvod a čas rozhodnutia.
     * Pôvodný záznam aj jeho položky zostávajú zachované.
     *
     * Vracia informáciu, či bola rezervácia aktualizovaná.
     */
    public function cancelEquipmentReservation(
        int $id,
        int $personId,
        string $reason
    ): bool {
        $sql = 'UPDATE rezervacia_vybavenia
                SET stav = :status,
                    datum_rozhodnutia = NOW(),
                    dovod_zamietnutia_zrusenia = :reason
                WHERE rezervacia_vybavenia_id = :id
                    AND osoba_osoba_id = :personId
                    AND stav IN (:pending, :approved)
                    AND datum_cas_zaciatku > NOW()';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'status' => 'cancelled',
            'reason' => $reason,
            'id' => $id,
            'personId' => $personId,
            'pending' => 'pending',
            'approved' => 'approved'
        ]);

        return $stmt->rowCount() === 1;
    }

    /**
     * Načíta rezervácie priestorov pridelených
     * konkrétnemu správcovi.
     *
     * Rezervácia sa vráti iba vtedy, ak všetky
     * jej priestory patria pod rovnakého správcu.
     *
     * Výsledok obsahuje aj údaje o žiadateľovi.
     */
    public function findSpaceReservationsByManagerId(
        int $managerId
    ): array {
        $sql = 'SELECT
                    r.rezervacia_priestoru_id AS reservation_id,
                    r.osoba_osoba_id AS person_id,
                    o.meno AS first_name,
                    o.priezvisko AS last_name,
                    r.ucel,
                    r.stav,
                    r.datum_cas_zaciatku,
                    r.datum_cas_konca,
                    r.datum_vytvorenia,
                    r.datum_rozhodnutia,
                    r.dovod_zamietnutia_zrusenia,
                    p.priestor_priestor_id AS resource_id,
                    s.nazov AS resource_name,
                    p.poradie,
                    1 AS quantity
                FROM rezervacia_priestoru r
                INNER JOIN osoba o
                    ON o.osoba_id = r.osoba_osoba_id
                INNER JOIN polozka_rezervacie_priestoru p
                    ON p.rezervacia_priestoru_rezervacia_priestoru_id
                    = r.rezervacia_priestoru_id
                INNER JOIN priestor s
                    ON s.priestor_id = p.priestor_priestor_id
                WHERE s.spravca_osoba_id = :managerId
                    AND NOT EXISTS (
                        SELECT 1
                        FROM polozka_rezervacie_priestoru p2
                        INNER JOIN priestor s2
                            ON s2.priestor_id
                            = p2.priestor_priestor_id
                        WHERE p2.rezervacia_priestoru_rezervacia_priestoru_id
                            = r.rezervacia_priestoru_id
                            AND NOT (
                                s2.spravca_osoba_id
                                <=> s.spravca_osoba_id
                            )
                    )
                ORDER BY
                    r.datum_vytvorenia DESC,
                    r.rezervacia_priestoru_id DESC,
                    p.poradie ASC';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'managerId' => $managerId
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Načíta rezervácie vybavenia prideleného
     * konkrétnemu správcovi.
     *
     * Rezervácia sa vráti iba vtedy, ak všetky
     * jej položky vybavenia patria pod rovnakého správcu.
     *
     * Výsledok obsahuje údaje o žiadateľovi
     * a rezervovanom množstve vybavenia.
     */
    public function findEquipmentReservationsByManagerId(
        int $managerId
    ): array {
        $sql = 'SELECT
                    r.rezervacia_vybavenia_id AS reservation_id,
                    r.osoba_osoba_id AS person_id,
                    o.meno AS first_name,
                    o.priezvisko AS last_name,
                    r.ucel,
                    r.stav,
                    r.datum_cas_zaciatku,
                    r.datum_cas_konca,
                    r.datum_vytvorenia,
                    r.datum_rozhodnutia,
                    r.dovod_zamietnutia_zrusenia,
                    p.vybavenie_vybavenie_id AS resource_id,
                    v.nazov AS resource_name,
                    p.poradie,
                    p.rezervovane_mnozstvo AS quantity
                FROM rezervacia_vybavenia r
                INNER JOIN osoba o
                    ON o.osoba_id = r.osoba_osoba_id
                INNER JOIN polozka_rezervacie_vybavenia p
                    ON p.rezervacia_vybavenia_rezervacia_vybavenia_id
                    = r.rezervacia_vybavenia_id
                INNER JOIN vybavenie v
                    ON v.vybavenie_id = p.vybavenie_vybavenie_id
                WHERE v.spravca_osoba_id = :managerId
                    AND NOT EXISTS (
                        SELECT 1
                        FROM polozka_rezervacie_vybavenia p2
                        INNER JOIN vybavenie v2
                            ON v2.vybavenie_id
                            = p2.vybavenie_vybavenie_id
                        WHERE p2.rezervacia_vybavenia_rezervacia_vybavenia_id
                            = r.rezervacia_vybavenia_id
                            AND NOT (
                                v2.spravca_osoba_id
                                <=> v.spravca_osoba_id
                            )
                    )
                ORDER BY
                    r.datum_vytvorenia DESC,
                    r.rezervacia_vybavenia_id DESC,
                    p.poradie ASC';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'managerId' => $managerId
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Načíta položky rezervácie priestorov.
     *
     * Voliteľné uzamknutie zabraňuje súbežnej zmene
     * položiek počas rozhodovania o rezervácii.
     */
    public function findSpaceReservationItems(
        int $reservationId,
        bool $forUpdate = false
    ): array {
        $sql = "
            SELECT
                priestor_priestor_id AS resource_id,
                poradie
            FROM polozka_rezervacie_priestoru
            WHERE rezervacia_priestoru_rezervacia_priestoru_id = :reservationId
            ORDER BY priestor_priestor_id
        ";

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'reservationId' => $reservationId
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Načíta položky rezervácie vybavenia
     * vrátane požadovaného množstva.
     *
     * Podporuje uzamknutie položiek v rámci transakcie.
     */
    public function findEquipmentReservationItems(
        int $reservationId,
        bool $forUpdate = false
    ): array {
        $sql = "
            SELECT
                vybavenie_vybavenie_id AS resource_id,
                rezervovane_mnozstvo AS quantity,
                poradie
            FROM polozka_rezervacie_vybavenia
            WHERE rezervacia_vybavenia_rezervacia_vybavenia_id = :reservationId
            ORDER BY vybavenie_vybavenie_id
        ";

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'reservationId' => $reservationId
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Uloží rozhodnutie správcu o rezervácii priestorov.
     *
     * Aktualizuje stav, správcu, dátum rozhodnutia
     * a prípadný dôvod zamietnutia.
     * Rozhodnúť možno iba o čakajúcej rezervácii.
     */
    public function decideSpaceReservation(
        int $reservationId,
        int $managerId,
        bool $approved,
        ?string $reason = null
    ): bool {
        $sql = "
            UPDATE rezervacia_priestoru
            SET
                stav = :status,
                spravca_osoba_id = :managerId,
                datum_rozhodnutia = NOW(),
                dovod_zamietnutia_zrusenia = :reason
            WHERE rezervacia_priestoru_id = :reservationId
              AND stav = 'pending'
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'status' => $approved
                ? 'approved'
                : 'rejected',
            'managerId' => $managerId,
            'reason' => $approved ? null : $reason,
            'reservationId' => $reservationId
        ]);

        return $stmt->rowCount() === 1;
    }

    /**
     * Uloží rozhodnutie správcu o rezervácii vybavenia.
     *
     * Aktualizuje stav, správcu, dátum rozhodnutia
     * a prípadný dôvod zamietnutia.
     * Rozhodnúť možno iba o čakajúcej rezervácii.
     */
    public function decideEquipmentReservation(
        int $reservationId,
        int $managerId,
        bool $approved,
        ?string $reason = null
    ): bool {
        $sql = "
            UPDATE rezervacia_vybavenia
            SET
                stav = :status,
                spravca_osoba_id = :managerId,
                datum_rozhodnutia = NOW(),
                dovod_zamietnutia_zrusenia = :reason
            WHERE rezervacia_vybavenia_id = :reservationId
              AND stav = 'pending'
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'status' => $approved
                ? 'approved'
                : 'rejected',
            'managerId' => $managerId,
            'reason' => $approved ? null : $reason,
            'reservationId' => $reservationId
        ]);

        return $stmt->rowCount() === 1;
    }
}