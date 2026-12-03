<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final readonly class AccountRepository
{
    public function __construct(private PDO $db)
    {
        // TODO: Doplniť implementáciu.
    }

    public function authenticate(string $email, string $password, string $ip): ?array
    {
        // TODO: Doplniť implementáciu.
    }

    public function identity(string $id): ?array
    {
        // TODO: Doplniť implementáciu.
    }
}
