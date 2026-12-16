<?php
declare(strict_types=1);

/*
 * bootstrap.php runs first, on every request. The order matters (brief §6.9):
 *  1. PHP's own error output off, errors logged
 *  2. work out the route (BASE, path, method, JSON or not)
 *  3. load ErrorHandler + SetupError, register request ID, output buffer and handlers
 *  4. autoloader
 *  5. settings, logger, configure the handlers
 *  6. plain HTTP -> https
 *  7. session, and the csrf check for every POST
 */

define('ROOT', __DIR__);

// 1 ─ PHP's own error output
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// 2 ─ the route
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
define('BASE', rtrim(dirname(dirname($scriptName)), '/'));           // e.g. /comp1230/assignments/project

$requestPath = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
if (BASE !== '' && str_starts_with($requestPath, BASE)) {
    $requestPath = substr($requestPath, strlen(BASE));
}
if ($requestPath === '') {
    $requestPath = '/';
}
if ($requestPath[0] !== '/') {
    $requestPath = '/not-found';                                      // '/projectX' is not inside BASE
}
$requestMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if ($requestMethod === 'HEAD') {
    $requestMethod = 'GET';
}
define('ROUTE_PATH', $requestPath);
define('ROUTE_METHOD', $requestMethod);
define('IS_JSON_ROUTE', str_starts_with($requestPath, '/api/'));

// 3 ─ the handlers (until the settings are read they act in production mode)
require ROOT . '/src/SetupError.php';
require ROOT . '/src/ErrorHandler.php';
App\ErrorHandler::register(bin2hex(random_bytes(16)), IS_JSON_ROUTE);

// 4 ─ the autoloader: App\Models\GroupModel -> src/Models/GroupModel.php
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = ROOT . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

foreach (['helpers', 'csrf', 'auth', 'database', 'response', 'routing'] as $lib) {
    require ROOT . '/lib/' . $lib . '.php';
}

// 5 ─ settings, logger
App\Config::load(ROOT);
$logger = new App\Logger(
    ROOT . '/logs/' . App\Config::get('errors', 'log_file'),
    (string) App\Config::get('errors', 'log_level'),
    App\ErrorHandler::requestId()
);
App\ErrorHandler::configure((string) App\Config::get('errors', 'mode'), $logger);

// 6 ─ plain HTTP goes to the same address on https
if (App\Config::get('app', 'https') === true) {
    $secure = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || ($_SERVER['SERVER_PORT'] ?? '') === '443'
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    if (!$secure) {
        header('Location: https://' . App\Config::get('app', 'host') . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
        exit;
    }
}

// 7 ─ session (Secure + HttpOnly) and the csrf token check on every POST
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => App\Config::get('app', 'https') === true,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
}
