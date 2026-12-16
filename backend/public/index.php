<?php
declare(strict_types=1);

// Koreň backendu (priečinok s app/ a .env). Podporované sú dve rozloženia:
//   repo:    backend/public/index.php      -> backend/
//   hosting: <web>/public/api/index.php    -> <web>/  (app/ a .env mimo
//            verejného priečinka, pozri scripts/package-hosting.sh)
$backendRoot = null;

foreach ([dirname(__DIR__), dirname(__DIR__, 2)] as $candidate) {
    if (is_file($candidate . '/app/Core/Router.php')) {
        $backendRoot = $candidate;
        break;
    }
}

if ($backendRoot === null) {
    error_log('SmartLab API: priečinok app/ sa nenašiel vedľa ' . __DIR__);
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo '{"error":{"code":"INTERNAL_SERVER_ERROR","message":"Nastala neočakávaná chyba servera."}}';
    exit;
}

// Načítanie potrebných tried.
require_once $backendRoot . '/app/Core/Router.php';
require_once $backendRoot . '/app/Core/Response.php';
require_once $backendRoot . '/app/Core/Session.php';
require_once $backendRoot . '/app/Core/Auth.php';
require_once $backendRoot . '/app/Controllers/AuthController.php';
require_once $backendRoot . '/app/Core/Env.php';
require_once $backendRoot . '/app/Core/Database.php';
require_once $backendRoot . '/app/Repositories/AccountRepository.php';
require_once $backendRoot . '/app/Core/Authorization.php';
require_once $backendRoot . '/app/Core/Csrf.php';
require_once $backendRoot . '/app/Controllers/SpaceController.php';
require_once $backendRoot . '/app/Repositories/SpaceRepository.php';
require_once $backendRoot . '/app/Repositories/EquipmentRepository.php';
require_once $backendRoot . '/app/Controllers/EquipmentController.php';
require_once $backendRoot . '/app/Core/AccessGuard.php';
require_once $backendRoot . '/app/Repositories/ReservationRepository.php';
require_once $backendRoot . '/app/Services/ReservationService.php';
require_once $backendRoot . '/app/Controllers/ReservationController.php';
require_once $backendRoot . '/app/Services/AccountService.php';
require_once $backendRoot . '/app/Controllers/AccountController.php';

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
use App\Repositories\ReservationRepository;
use App\Services\ReservationService;
use App\Controllers\ReservationController;
use App\Services\AccountService;
use App\Controllers\AccountController;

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
Env::load($backendRoot . '/.env');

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

    // Prihlásenie a registrácia nevyžadujú autentifikáciu ani CSRF token.
    $isPublicAuthRoute = $method === 'POST'
        && in_array($path, [
            '/api/auth/login',
            '/api/auth/register',
        ], true);

    if (!$isPublicAuthRoute) {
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
        $_ENV['DB_PASSWORD'],
        // Prázdny alebo chýbajúci DB_PORT znamená predvolený port MySQL.
        (int) (trim($_ENV['DB_PORT'] ?? '') ?: 3306)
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

/**
 * Vytvorí controller pre správu rezervácií.
 */
function createReservationController(): ?ReservationController
{
    try {
        $pdo = createDatabaseConnection();
    } catch (\RuntimeException $e) {
        error_log($e->getMessage());

        Response::error(
            'SERVICE_UNAVAILABLE',
            'Služba je momentálne nedostupná.',
            503
        );

        return null;
    }

    $accountRepository = new AccountRepository($pdo);
    $reservationRepository = new ReservationRepository($pdo);

    $service = new ReservationService(
        $pdo,
        $reservationRepository
    );

    return new ReservationController(
        $service,
        $accountRepository
    );
}

// Vytvorenie rezervácie priestorov.
$router->add(
    'POST',
    '/api/reservations/spaces',
    function (): void {
        $controller = createReservationController();
        $controller?->createSpaceReservation();
    }
);

// Vytvorenie rezervácie vybavenia.
$router->add(
    'POST',
    '/api/reservations/equipment',
    function (): void {
        $controller = createReservationController();
        $controller?->createEquipmentReservation();
    }
);

// Zoznam vlastných rezervácií.
$router->add(
    'GET',
    '/api/reservations/my',
    function (): void {
        $controller = createReservationController();
        $controller?->getOwnReservations();
    }
);

// Zoznam rezervácií pridelených správcovi.
$router->add(
    'GET',
    '/api/reservations/assigned',
    function (): void {
        $controller = createReservationController();
        $controller?->getAssignedReservations();
    }
);

// Zrušenie vlastnej rezervácie priestorov.
$router->add(
    'POST',
    '/api/reservations/spaces/{id}/cancel',
    function (string $id): void {
        $controller = createReservationController();
        $controller?->cancelReservation('space', $id);
    }
);

// Zrušenie vlastnej rezervácie vybavenia.
$router->add(
    'POST',
    '/api/reservations/equipment/{id}/cancel',
    function (string $id): void {
        $controller = createReservationController();
        $controller?->cancelReservation('equipment', $id);
    }
);

// Schválenie rezervácie priestorov.
$router->add(
    'POST',
    '/api/reservations/spaces/{id}/approve',
    function (string $id): void {
        $controller = createReservationController();
        $controller?->approveReservation('space', $id);
    }
);

// Zamietnutie rezervácie priestorov.
$router->add(
    'POST',
    '/api/reservations/spaces/{id}/reject',
    function (string $id): void {
        $controller = createReservationController();
        $controller?->rejectReservation('space', $id);
    }
);

// Schválenie rezervácie vybavenia.
$router->add(
    'POST',
    '/api/reservations/equipment/{id}/approve',
    function (string $id): void {
        $controller = createReservationController();
        $controller?->approveReservation('equipment', $id);
    }
);

// Zamietnutie rezervácie vybavenia.
$router->add(
    'POST',
    '/api/reservations/equipment/{id}/reject',
    function (string $id): void {
        $controller = createReservationController();
        $controller?->rejectReservation('equipment', $id);
    }
);

/**
 * Vytvorí controller pre správu používateľských účtov.
 */
function createAccountController(): ?AccountController
{
    try {
        $pdo = createDatabaseConnection();
    } catch (\RuntimeException $e) {
        error_log($e->getMessage());

        Response::error(
            'SERVICE_UNAVAILABLE',
            'Služba je momentálne nedostupná.',
            503
        );

        return null;
    }

    $repository = new AccountRepository($pdo);

    $service = new AccountService(
        $pdo,
        $repository
    );

    return new AccountController(
        $repository,
        $service
    );
}

// Registrácia nového používateľa.
$router->add(
    'POST',
    '/api/auth/register',
    function (): void {
        $controller = createAccountController();
        $controller?->register();
    }
);

// Zoznam účtov čakajúcich na schválenie.
$router->add(
    'GET',
    '/api/accounts/pending',
    function (): void {
        $controller = createAccountController();
        $controller?->getPendingAccounts();
    }
);

// Schválenie používateľského účtu.
$router->add(
    'POST',
    '/api/accounts/{id}/approve',
    function (string $id): void {
        $controller = createAccountController();
        $controller?->approveAccount($id);
    }
);

// Zamietnutie používateľského účtu.
$router->add(
    'POST',
    '/api/accounts/{id}/reject',
    function (string $id): void {
        $controller = createAccountController();
        $controller?->rejectAccount($id);
    }
);

// Spracovanie prichádzajúcej HTTP požiadavky.
$router->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI']
);