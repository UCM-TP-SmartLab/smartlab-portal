<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ResourceRepository
{
    private const string CATALOG = 'SELECT id, typ AS kind, nazov AS name, popis AS description,
        kapacita AS capacity, celkove_mnozstvo AS quantity,
        (SELECT nazov_suboru FROM obrazky_zdrojov WHERE zdroj_id = zdroj.id ORDER BY id DESC LIMIT 1) AS filename
        FROM zdroj WHERE typ = :kind AND datum_archivacie IS NULL';

    public function __construct(private readonly PDO $db)
    {
    }

    public function list(string $kind): array
    {
        $query = $this->db->prepare(self::CATALOG . ' ORDER BY nazov, id');
        $query->execute(['kind' => $kind]);

        return array_map(self::resource(...), $query->fetchAll());
    }

    public function find(string $kind, string $id): ?array
    {
        $query = $this->db->prepare(self::CATALOG . ' AND id = :id');
        $query->execute(['kind' => $kind, 'id' => $id]);
        $row = $query->fetch();

        return $row === false ? null : self::resource($row);
    }

    public function occupied(string $id, string $from, string $to): array
    {
        $query = $this->db->prepare(
            "SELECT id, datum_cas_zaciatku AS starts_at, datum_cas_konca AS ends_at, stav AS status
             FROM rezervacia
             WHERE zdroj_id = ? AND datum_cas_zaciatku < ? AND datum_cas_konca > ?
             AND stav IN ('pending', 'approved') ORDER BY datum_cas_zaciatku, id"
        );
        $query->execute([$id, $to, $from]);
        return $query->fetchAll();
    }

    private static function resource(array $row): array
    {
        $resource = [
            'id' => (string) $row['id'],
            'type' => $row['kind'],
            'name' => $row['name'],
            'description' => $row['description'],
        ];

        if ($row['kind'] === 'room') {
            $resource['capacity'] = (int) $row['capacity'];
        } else {
            $resource['quantity'] = (int) $row['quantity'];
        }
        if ($row['filename'] !== null) {
            $resource['imageUrl'] = '/api/resource-images/' . $row['filename'];
        }

        return $resource;
    }
}
