<?php
declare(strict_types=1);

// Načítanie potrebných tried.
require_once __DIR__ . '/../app/Core/Router.php';
require_once __DIR__ . '/../app/Core/Response.php';
require_once __DIR__ . '/../app/Core/Session.php';
require_once __DIR__ . '/../app/Core/Auth.php';
require_once __DIR__ . '/../app/Controllers/AuthController.php';
require_once __DIR__ . '/../app/Core/Env.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Repositories/AccountRepository.php';
require_once __DIR__ . '/../app/Core/Authorization.php';

use App\Core\Router;
use App\Core\Response;
use App\Controllers\AuthController;
use App\Core\Env;
use App\Core\Database;
use App\Repositories\AccountRepository;

// Povolená adresa frontendovej aplikácie.
$allowedOrigin = 'http://localhost:4200';

// Kontrola pôvodu HTTP požiadavky.
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if ($origin === $allowedOrigin) {
    header('Access-Control-Allow-Origin: ' . $allowedOrigin);
    header('Vary: Origin');
}

// Povolené HTTP metódy a hlavičky.
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');


// Spracovanie predbežnej CORS požiadavky.
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    if ($origin !== $allowedOrigin) {
        Response::error(
            'FORBIDDEN_ORIGIN',
            'Nepovolený pôvod požiadavky.',
            403
        );
        exit;
    }

    http_response_code(204);
    exit;
}

/**
 * Vytvorí databázové pripojenie podľa konfigurácie.
 */
function createDatabaseConnection(): \PDO
{
    Env::load(__DIR__ . '/../.env');

    return Database::connect(
        $_ENV['DB_HOST'],
        $_ENV['DB_NAME'],
        $_ENV['DB_USER'],
        $_ENV['DB_PASSWORD']
    );
}

// Vytvorenie inštancie routera.
$router = new Router();

// Registrácia testovacej API trasy.

$router->add('GET', '/api/spaces', function(): void {
    Response::json([
        'data' => [
            'message' => 'Zoznam priestorov SmartLab'
        ]
    ]);
});

$router->add('GET', '/api/spaces/{id}', function(string $id): void {
    Response::json([
        'data' => [
            'id' => $id,
            'message' => 'Detail priestoru SmartLab'
        ]
    ]);
});

// Prihlásenie používateľa.
$router->add('POST', '/api/auth/login', function(): void {
    try {
        $pdo = createDatabaseConnection();

        $repository = new AccountRepository($pdo);

        $controller = new AuthController();
        $controller->login($repository);

    } catch (\PDOException | \RuntimeException $e) {
        error_log($e->getMessage());

        Response::error(
            'SERVICE_UNAVAILABLE',
            'Služba je momentálne nedostupná.',
            503
        );
    }
});

// Informácia o aktuálne prihlásenej osobe.
$router->add('GET', '/api/auth/me', function(): void {
    try {
        $pdo = createDatabaseConnection();

        $repository = new AccountRepository($pdo);

        $controller = new AuthController();
        $controller->me($repository);
    } catch (\RuntimeException $e) {
        error_log($e->getMessage());

        Response::error(
            'SERVICE_UNAVAILABLE',
            'Služba je momentálne nedostupná.',
            503
        );
    }
});

// Odhlásenie aktuálne prihláseného používateľa.
$router->add('POST', '/api/auth/logout', function(): void {
    $controller = new AuthController();
    $controller->logout();
});

// Spracovanie prichádzajúcej HTTP požiadavky.
$router->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI']
);