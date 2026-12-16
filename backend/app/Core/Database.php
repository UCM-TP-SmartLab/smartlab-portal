<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    /**
     * Port je potrebný na hostingu, kde databázový server nebeží na
     * predvolenom porte 3306 (napr. WebSupport: MySQL 8.4 na porte 3317).
     */
    public static function connect(
        string $host,
        string $dbname,
        string $username,
        string $password,
        int $port = 3306
    ): PDO {
        if ($port < 1 || $port > 65535) {
            throw new RuntimeException("Neplatný port databázy.");
        }

        $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ];

        try {
            return new PDO(
                $dsn,
                $username,
                $password,
                $options
            );
        } catch (PDOException $e) {
            throw new RuntimeException(
                "Nepodarilo sa pripojiť k databáze.",
                0,
                $e
            );
        }
    }
}