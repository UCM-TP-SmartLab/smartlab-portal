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
require_once __DIR__ . '/../app/Core/Csrf.php';
require_once __DIR__ . '/../app/Controllers/SpaceController.php';
require_once __DIR__ . '/../app/Repositories/SpaceRepository.php';
require_once __DIR__ . '/../app/Repositories/EquipmentRepository.php';
require_once __DIR__ . '/../app/Controllers/EquipmentController.php';

use App\Core\Router;
use App\Core\Response;
use App\Controllers\AuthController;
use App\Core\Env;
use App\Core\Database;
use App\Repositories\AccountRepository;
use App\Core\Csrf;
use App\Core\Auth;
use App\Controllers\SpaceController;
use App\Repositories\SpaceRepository;
use App\Repositories\EquipmentRepository;
use App\Controllers\EquipmentController;

// Nastavenie zobrazovania a zaznamenávania PHP chýb.
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Centrálne spracovanie neočakávaných výnimiek a chýb.
set_exception_handler(function (\Throwable $e): void {
    error_log((string) $e);

    Response::error(
        'INTERNAL_SERVER_ERROR',
        'Nastala neočakávaná chyba servera.',
        500
    );
});

// Načítanie konfigurácie aplikácie.
Env::load(__DIR__ . '/../.env');

// Povolené adresy frontendovej aplikácie.
$allowedOrigins = array_filter(
    array_map(
        'trim',
        explode(',', $_ENV['ALLOWED_ORIGINS'] ?? '')
    )
);

// Kontrola pôvodu HTTP požiadavky
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$isAllowedOrigin = in_array($origin, $allowedOrigins, true);

header('Vary: Origin');

if ($isAllowedOrigin) {
    header('Access-Control-Allow-Origin: '.$origin);
}

// Povolené HTTP metódy a hlavičky.
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');
header('Access-Control-Allow-Credentials: true');


// Spracovanie predbežnej CORS požiadavky.
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    if (!$isAllowedOrigin) {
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

// Kontrola požiadaviek meniacich údaje.
$method = $_SERVER['REQUEST_METHOD'];

if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
    if ($origin !== '' && !$isAllowedOrigin) {
        Response::error(
            'FORBIDDEN_ORIGIN',
            'Nepovolený pôvod požiadavky.',
            403
        );
        exit;
    }

    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

    // Prihlásenie nevyžaduje autentifikáciu ani CSRF token.
    if (!($method === 'POST' && $path === '/api/auth/login')) {
        if (!Auth::check()) {
            Response::error(
                'UNAUTHENTICATED',
                'Používateľ nie je prihlásený.',
                401
            );
            exit;
        }

        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

        if (!Csrf::validate($token)) {
            Response::error(
                'INVALID_CSRF_TOKEN',
                'Neplatný alebo chýbajúci CSRF token.',
                403
            );
            exit;
        }
    }
}

/**
 * Vytvorí databázové pripojenie podľa konfigurácie.
 */
function createDatabaseConnection(): \PDO
{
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
    // Neprihlásený používateľ nepotrebuje databázové pripojenie.
    if (!Auth::check()) {
        header('Cache-Control: no-store');
        header('Pragma: no-cache');

        Response::error(
            'UNAUTHENTICATED',
            'Používateľ nie je prihlásený.',
            401
        );

        return;
    }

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