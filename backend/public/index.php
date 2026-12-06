<?php
declare(strict_types=1);

// Načítanie triedy Router.
require_once __DIR__ . '/../app/Core/Router.php';
require_once __DIR__ . '/../app/Core/Response.php';
require_once __DIR__ . '/../app/Controllers/SpaceController.php';
require_once __DIR__ . '/../app/Core/Env.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Repositories/SpaceRepository.php';
require_once __DIR__ . '/../app/Repositories/EquipmentRepository.php';
require_once __DIR__ . '/../app/Controllers/EquipmentController.php';

use App\Core\Router;
use App\Core\Response;
use App\Controllers\SpaceController;
use App\Core\Env;
use App\Core\Database;
use App\Repositories\SpaceRepository;
use App\Repositories\EquipmentRepository;
use App\Controllers\EquipmentController;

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

// Vytvorenie databázového pripojenia.
function createDatabaseConnection(): PDO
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

// Zoznam všetkých priestorov.
$router->add('GET', '/api/spaces', function(): void {
    try {
        $pdo = createDatabaseConnection();
        $repository = new SpaceRepository($pdo);
        $controller = new SpaceController($repository);

        $controller->index();
    } catch (\RuntimeException $e) {
        error_log((string) $e);

        Response::error(
            'SERVICE_UNAVAILABLE',
            'Služba je momentálne nedostupná.',
            503
        );
    }
});

// Detail konkrétneho priestoru.
$router->add('GET', '/api/spaces/{id}', function(string $id): void {
    try {
        $pdo = createDatabaseConnection();
        $repository = new SpaceRepository($pdo);
        $controller = new SpaceController($repository);

        $controller->show($id);
    } catch (\RuntimeException $e) {
        error_log((string) $e);

        Response::error(
            'SERVICE_UNAVAILABLE',
            'Služba je momentálne nedostupná.',
            503
        );
    }
});

// Verejný katalóg – zoznam všetkého vybavenia.
$router->add('GET', '/api/equipment', function (): void {
    try {
        $pdo = createDatabaseConnection();
        $repository = new EquipmentRepository($pdo);
        $controller = new EquipmentController($repository);

        $controller->index();
    } catch (\RuntimeException $e) {
        error_log((string) $e);

        Response::error(
            'SERVICE_UNAVAILABLE',
            'Služba je momentálne nedostupná.',
            503
        );
    }
});

// Verejný katalóg – detail vybavenia podľa ID.
$router->add('GET', '/api/equipment/{id}', function (string $id): void {
    try {
        $pdo = createDatabaseConnection();
        $repository = new EquipmentRepository($pdo);
        $controller = new EquipmentController($repository);

        $controller->show($id);
    } catch (\RuntimeException $e) {
        error_log((string) $e);

        Response::error(
            'SERVICE_UNAVAILABLE',
            'Služba je momentálne nedostupná.',
            503
        );
    }
});

// Spracovanie prichádzajúcej HTTP požiadavky.
$router->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI']
);