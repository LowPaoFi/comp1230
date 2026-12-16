<?php
declare(strict_types=1);

/*
 * The front controller. Every request that is not a real file ends here.
 * bootstrap.php has already worked out the route, started the session and
 * checked the csrf token of every POST.
 */
require dirname(__DIR__) . '/bootstrap.php';

use App\Controllers\ApiController;
use App\Controllers\AuthController;
use App\Controllers\ErrorController;
use App\Controllers\GroupController;
use App\Controllers\MembershipController;
use App\Controllers\TeamController;

// method, route, controller class, method. {id} is digits only.
$routes = [
    ['GET',  '/',                        GroupController::class,      'home'],
    ['GET',  '/register',                AuthController::class,       'showRegister'],
    ['POST', '/register',                AuthController::class,       'register'],
    ['GET',  '/login',                   AuthController::class,       'showLogin'],
    ['POST', '/login',                   AuthController::class,       'login'],
    ['POST', '/logout',                  AuthController::class,       'logout'],
    ['GET',  '/groups/add',              GroupController::class,      'showCreate'],
    ['POST', '/groups/add',              GroupController::class,      'create'],
    ['GET',  '/groups/{id}',             GroupController::class,      'show'],
    ['GET',  '/groups/{id}/edit',        GroupController::class,      'showEdit'],
    ['POST', '/groups/{id}/edit',        GroupController::class,      'update'],
    ['POST', '/groups/{id}/delete',      GroupController::class,      'delete'],
    ['POST', '/groups/{id}/join',        MembershipController::class, 'join'],
    ['POST', '/groups/{id}/leave',       MembershipController::class, 'leave'],
    ['GET',  '/groups/{id}/members.csv', GroupController::class,      'membersCsv'],
    ['GET',  '/my-groups',               GroupController::class,      'myGroups'],
    ['GET',  '/team',                    TeamController::class,       'show'],
    ['GET',  '/api/groups/upcoming',     ApiController::class,        'upcoming'],
];

foreach ($routes as [$method, $pattern, $class, $action]) {
    if ($method !== ROUTE_METHOD) {
        continue;
    }
    $ids = matchRoute($pattern, ROUTE_PATH);
    if ($ids === null) {
        continue;
    }
    (new $class())->$action(...$ids);
    exit;
}

// Anything not in the table (old file names, /groups/abc, other methods): 404.
ErrorController::notFound();
