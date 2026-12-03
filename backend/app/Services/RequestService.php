<?php
declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use PDO;

final readonly class RequestService
{
    public function __construct(private PDO $db, private bool $reservation)
    {
        // TODO: Doplniť implementáciu.
    }

    public function list(?string $owner): array
    {
        // TODO: Doplniť implementáciu.
    }

    public function detail(string $id, ?string $owner): array
    {
        // TODO: Doplniť implementáciu.
    }

    public function create(array $data, string $owner): array
    {
        // TODO: Doplniť implementáciu.
    }

    public function transition(string $id, string $actor, string $status, ?string $reason, bool $ownerOnly): array
    {
        // TODO: Doplniť implementáciu.
    }

    private function insertAccess(string $owner, string $purpose): string
    {
        // TODO: Doplniť implementáciu.
    }

    private function insertReservation(array $data, string $owner, string $purpose): string
    {
        // TODO: Doplniť implementáciu.
    }

    private function assertCapacity(string $id, string $from, string $to, int $remaining): void
    {
        // TODO: Doplniť implementáciu.
    }

    private static function instant(mixed $value): DateTimeImmutable
    {
        // TODO: Doplniť implementáciu.
    }

    private static function withinHours(?string $hours, DateTimeImmutable $start, DateTimeImmutable $end): bool
    {
        // TODO: Doplniť implementáciu.
    }

    private static function ambiguous(DateTimeImmutable $local): bool
    {
        // TODO: Doplniť implementáciu.
    }

    private function read(string $id, ?string $owner, bool $lock = false): array
    {
        // TODO: Doplniť implementáciu.
    }

    private function history(string $id, string $actor, string $status, ?string $reason): void
    {
        // TODO: Doplniť implementáciu.
    }

    private function notify(string|int $owner, string $id, string $status): void
    {
        // TODO: Doplniť implementáciu.
    }

    private function serialize(array $row): array
    {
        // TODO: Doplniť implementáciu.
    }

    private function table(): string
    {
        // TODO: Doplniť implementáciu.
    }

    private function historyTable(): array
    {
        // TODO: Doplniť implementáciu.
    }
}
