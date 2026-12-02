<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;
use Throwable;

final readonly class AccountRepository
{
    public function __construct(private PDO $db)
    {
    }

    /** @throws Throwable */
    public function authenticate(string $email, string $password, string $ip): ?array
    {
        $key = hash('sha256', $ip . "\0" . strtolower($email));
        $this->db->beginTransaction();
        try {
            $attempt = $this->db->prepare(
                'INSERT INTO pokusy_o_prihlasenie (kluc_pokusu, pocet_neuspechov, zaciatok_intervalu)
                 VALUES (UNHEX(?), 1, UTC_TIMESTAMP())
                 ON DUPLICATE KEY UPDATE
                    pocet_neuspechov = IF(zaciatok_intervalu <= UTC_TIMESTAMP() - INTERVAL 15 MINUTE, 1, LEAST(pocet_neuspechov + 1, 6)),
                    zaciatok_intervalu = IF(zaciatok_intervalu <= UTC_TIMESTAMP() - INTERVAL 15 MINUTE, UTC_TIMESTAMP(), zaciatok_intervalu)'
            );
            $attempt->execute([$key]);
            $count = $this->db->prepare('SELECT pocet_neuspechov FROM pokusy_o_prihlasenie WHERE kluc_pokusu = UNHEX(?)');
            $count->execute([$key]);
            if ((int) $count->fetchColumn() > 5) {
                $this->db->commit();
                return null;
            }

            $query = $this->db->prepare(
                'SELECT a.osoba_id, a.hash_hesla, a.stav_uctu
                 FROM osoba p JOIN prihlasovacie_ucty a ON a.osoba_id = p.osoba_id WHERE p.email = ?'
            );
            $query->execute([$email]);
            $account = $query->fetch();
            $hash = $account['hash_hesla'] ?? '$2y$12$8HIDsVKJq7B8Z6QiFh8Do.7AukYrC4zMNuVtZiJuHQVBs.i7giLA6';
            $verified = password_verify($password, $hash);
            $identity = $verified && $account && $account['stav_uctu']
                ? $this->identity((string) $account['osoba_id'])
                : null;
            if ($identity !== null) {
                $clear = $this->db->prepare('DELETE FROM pokusy_o_prihlasenie WHERE kluc_pokusu = UNHEX(?)');
                $clear->execute([$key]);
            }
            $this->db->commit();
            return $identity;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function identity(string $id): ?array
    {
        $query = $this->db->prepare(
            "SELECT p.osoba_id AS id, CONCAT_WS(' ', p.meno, p.priezvisko) AS name, r.rola AS role
             FROM osoba p JOIN prihlasovacie_ucty a ON a.osoba_id = p.osoba_id
             JOIN roly_uctov r ON r.osoba_id = p.osoba_id
             WHERE p.osoba_id = ? AND a.stav_uctu = 1
             ORDER BY FIELD(r.rola, 'admin', 'manager', 'student') LIMIT 1"
        );
        $query->execute([$id]);
        $identity = $query->fetch();
        if ($identity === false) {
            return null;
        }
        $identity['id'] = (string) $identity['id'];
        return $identity;
    }
}
