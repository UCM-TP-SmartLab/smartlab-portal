<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\ApiProblem;
use App\Core\ProtectedApi;
use DateTimeImmutable;
use DateTimeZone;
use DateMalformedStringException;
use PDO;
use Throwable;

final readonly class RequestService
{
    public function __construct(private PDO $db, private bool $reservation)
    {
    }

    public function list(?string $owner): array
    {
        $table = $this->table();
        $sql = "SELECT * FROM $table";
        if ($owner !== null) {
            $sql .= ' WHERE ziadatel_osoba_id = ?';
        }
        $query = $this->db->prepare($sql . ' ORDER BY datum_vytvorenia DESC, id DESC');
        $query->execute($owner === null ? [] : [$owner]);
        return array_map($this->serialize(...), $query->fetchAll());
    }

    /** @throws DateMalformedStringException */
    public function detail(string $id, ?string $owner): array
    {
        return $this->serialize($this->read($id, $owner));
    }

    /** @throws Throwable */
    public function create(array $data, string $owner): array
    {
        $purpose = ProtectedApi::text($data['purpose'] ?? null, 1000);
        $this->db->beginTransaction();
        try {
            $id = $this->reservation
                ? $this->insertReservation($data, $owner, $purpose)
                : $this->insertAccess($owner, $purpose);
            $this->history($id, $owner, 'pending', null);
            $item = $this->detail($id, $owner);
            $this->db->commit();
            return $item;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    /** @throws Throwable */
    public function transition(string $id, string $actor, string $status, ?string $reason, bool $ownerOnly): array
    {
        $this->db->beginTransaction();
        try {
            $record = $this->read($id, $ownerOnly ? $actor : null, true);
            $allowed = $ownerOnly ? ['pending', 'approved'] : ['pending'];
            if (!in_array($record['stav'], $allowed, true)) {
                throw new ApiProblem('STATUS_CONFLICT', 'Stav záznamu sa už zmenil.', 409);
            }
            $table = $this->table();
            $update = $this->db->prepare("UPDATE $table SET stav = ? WHERE id = ?");
            $update->execute([$status, $id]);
            $this->history($id, $actor, $status, $reason);
            if (!$ownerOnly) {
                $this->notify($record['ziadatel_osoba_id'], $id, $status);
            }
            $item = $this->detail($id, null);
            $this->db->commit();
            return $item;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    private function insertAccess(string $owner, string $purpose): string
    {
        $insert = $this->db->prepare('INSERT INTO ziadosti_o_pristup (ziadatel_osoba_id, ucel) VALUES (?, ?)');
        $insert->execute([$owner, $purpose]);
        return $this->db->lastInsertId();
    }

    private function insertReservation(array $data, string $owner, string $purpose): string
    {
        $resource = ProtectedApi::text($data['resourceId'] ?? null, 30);
        $equipment = str_starts_with($resource, 'equipment-');
        $id = ProtectedApi::id($equipment ? substr($resource, strlen('equipment-')) : $resource);
        $kind = $equipment ? 'equipment' : 'room';
        $from = self::instant($data['startUtc'] ?? null);
        $to = self::instant($data['endUtc'] ?? null);
        $quantity = $data['quantity'] ?? null;
        $local = new DateTimeZone('Europe/Bratislava');
        $start = $from->setTimezone($local);
        $end = $to->setTimezone($local);
        if ($from >= $to || $from <= new DateTimeImmutable() || $start->format('Y-m-d') !== $end->format('Y-m-d') ||
            $start->format('H:i:s') >= $end->format('H:i:s') ||
            !is_int($quantity) || $quantity < 1 || self::ambiguous($start) || self::ambiguous($end)
        ) {
            throw new ApiProblem('INVALID_RESERVATION', 'Skontrolujte dátum, čas a počet kusov.', 400);
        }
        $query = $this->db->prepare('SELECT celkove_mnozstvo, otvaracie_hodiny
            FROM zdroj WHERE id = ? AND typ = ? AND datum_archivacie IS NULL FOR UPDATE');
        $query->execute([$id, $kind]);
        $row = $query->fetch();
        if (!$row) {
            throw new ApiProblem('RESOURCE_NOT_FOUND', 'Zdroj sa nenašiel.', 404);
        }
        $capacity = $equipment ? (int) $row['celkove_mnozstvo'] : 1;
        if ($quantity > $capacity || !self::withinHours($row['otvaracie_hodiny'], $start, $end)) {
            throw new ApiProblem('INVALID_RESERVATION', 'Skontrolujte otváracie hodiny a počet kusov.', 400);
        }
        $begin = $from->format('Y-m-d H:i:s');
        $finish = $to->format('Y-m-d H:i:s');
        $this->assertCapacity($id, $begin, $finish, $capacity - $quantity);
        $insert = $this->db->prepare('INSERT INTO rezervacia
            (zdroj_id, ziadatel_osoba_id, datum_cas_zaciatku, datum_cas_konca, rezervovane_mnozstvo, ucel)
            VALUES (?, ?, ?, ?, ?, ?)');
        $insert->execute([$id, $owner, $begin, $finish, $quantity, $purpose]);
        return $this->db->lastInsertId();
    }

    private function assertCapacity(string $id, string $from, string $to, int $remaining): void
    {
        $query = $this->db->prepare("SELECT datum_cas_zaciatku, datum_cas_konca, rezervovane_mnozstvo FROM rezervacia
             WHERE zdroj_id = ? AND datum_cas_zaciatku < ? AND datum_cas_konca > ? AND stav IN ('pending', 'approved')");
        $query->execute([$id, $to, $from]);
        $changes = [];
        foreach ($query as $row) {
            $start = max($from, $row['datum_cas_zaciatku']);
            $end = min($to, $row['datum_cas_konca']);
            $changes[$start] = ($changes[$start] ?? 0) + (int) $row['rezervovane_mnozstvo'];
            $changes[$end] = ($changes[$end] ?? 0) - (int) $row['rezervovane_mnozstvo'];
        }
        ksort($changes);
        $used = 0;
        foreach ($changes as $change) {
            $used += $change;
            if ($used > $remaining) {
                throw new ApiProblem('RESERVATION_CONFLICT', 'Vybraný termín je obsadený.', 409);
            }
        }
    }

    private static function instant(mixed $value): DateTimeImmutable
    {
        $date = is_string($value) && preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}\.000Z$/D', $value)
            ? DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i:s.000\\Z', $value, new DateTimeZone('UTC'))
            : false;
        if (!$date || $date->format('Y-m-d\\TH:i:s.000\\Z') !== $value) {
            throw new ApiProblem('INVALID_TIME', 'Očakáva sa platný čas UTC.', 400);
        }
        return $date;
    }

    private static function withinHours(?string $hours, DateTimeImmutable $start, DateTimeImmutable $end): bool
    {
        if ($hours === null) {
            return true;
        }
        $periods = json_decode($hours, true)[$start->format('N')] ?? [];
        foreach ($periods as $period) {
            if ($start->format('H:i:s') >= $period['start'] . ':00' && $end->format('H:i:s') <= $period['end'] . ':00') {
                return true;
            }
        }
        return false;
    }

    private static function ambiguous(DateTimeImmutable $local): bool
    {
        $stamp = $local->getTimestamp();
        $zone = $local->getTimezone();
        foreach ($zone->getTransitions($stamp - 86400, $stamp + 86400) as $transition) {
            $difference = $local->getOffset() - $transition['offset'];
            if ($difference !== 0 &&
                $local->setTimestamp($stamp + $difference)->format('Y-m-d H:i:s') === $local->format('Y-m-d H:i:s')
            ) {
                return true;
            }
        }
        return false;
    }

    private function read(string $id, ?string $owner, bool $lock = false): array
    {
        $table = $this->table();
        $sql = "SELECT * FROM $table WHERE id = ?";
        $params = [ProtectedApi::id($id)];
        if ($owner !== null) {
            $sql .= ' AND ziadatel_osoba_id = ?';
            $params[] = $owner;
        }
        $query = $this->db->prepare($sql . ($lock ? ' FOR UPDATE' : ''));
        $query->execute($params);
        $row = $query->fetch();
        if (!$row) {
            throw new ApiProblem('REQUEST_NOT_FOUND', 'Záznam sa nenašiel.', 404);
        }
        return $row;
    }

    private function history(string $id, string $actor, string $status, ?string $reason): void
    {
        $query = $this->db->prepare($this->reservation
            ? 'INSERT INTO historia_rezervacii (rezervacia_id, rozhodujuca_osoba_id, stav, dovod) VALUES (?, ?, ?, ?)'
            : 'INSERT INTO historia_ziadosti_o_pristup (ziadost_o_pristup_id, rozhodujuca_osoba_id, stav, dovod) VALUES (?, ?, ?, ?)');
        $query->execute([$id, $actor, $status, $reason]);
    }

    private function notify(string|int $owner, string $id, string $status): void
    {
        $message = $status === 'approved' ? 'Vaša žiadosť bola schválená.' : 'Vaša žiadosť bola zamietnutá.';
        $query = $this->db->prepare($this->reservation
            ? 'INSERT INTO notifikacie (ziadatel_osoba_id, rezervacia_id, sprava) VALUES (?, ?, ?)'
            : 'INSERT INTO notifikacie (ziadatel_osoba_id, ziadost_o_pristup_id, sprava) VALUES (?, ?, ?)');
        $query->execute([$owner, $id, $message]);
    }

    /** @throws DateMalformedStringException */
    private function serialize(array $row): array
    {
        [$table, $key] = $this->historyTable();
        $history = $this->db->prepare("SELECT stav, dovod, datum_rozhodnutia FROM $table WHERE $key = ? ORDER BY id");
        $history->execute([$row['id']]);
        $utc = new DateTimeZone('UTC');
        $item = [
            'id' => (string) $row['id'],
            'ownerId' => (string) $row['ziadatel_osoba_id'],
            'purpose' => $row['ucel'],
            'status' => $row['stav'],
            'history' => array_map(static fn (array $event): array => array_filter([
                'status' => $event['stav'],
                'at' => (new DateTimeImmutable($event['datum_rozhodnutia'], $utc))->format(DATE_ATOM),
                'reason' => $event['dovod'],
            ], static fn ($value) => $value !== null), $history->fetchAll()),
        ];
        $last = end($item['history']);
        if (isset($last['reason'])) {
            $item['reason'] = $last['reason'];
        }
        if (!$this->reservation) {
            return $item;
        }
        $query = $this->db->prepare('SELECT typ FROM zdroj WHERE id = ?');
        $query->execute([$row['zdroj_id']]);
        $kind = $query->fetchColumn();
        $from = new DateTimeImmutable($row['datum_cas_zaciatku'], $utc);
        $to = new DateTimeImmutable($row['datum_cas_konca'], $utc);
        $local = new DateTimeZone('Europe/Bratislava');
        return $item + [
            'resourceId' => ($kind === 'equipment' ? 'equipment-' : '') . $row['zdroj_id'],
            'startUtc' => $from->format(DATE_ATOM),
            'endUtc' => $to->format(DATE_ATOM),
            'date' => $from->setTimezone($local)->format('Y-m-d'),
            'start' => $from->setTimezone($local)->format('H:i'),
            'end' => $to->setTimezone($local)->format('H:i'),
            'quantity' => (int) $row['rezervovane_mnozstvo'],
        ];
    }

    private function table(): string
    {
        return $this->reservation ? 'rezervacia' : 'ziadosti_o_pristup';
    }

    private function historyTable(): array
    {
        return $this->reservation
            ? ['historia_rezervacii', 'rezervacia_id']
            : ['historia_ziadosti_o_pristup', 'ziadost_o_pristup_id'];
    }
}
