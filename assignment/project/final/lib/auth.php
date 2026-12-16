<?php
declare(strict_types=1);

function currentUserId(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

function currentUserName(): ?string
{
    return isset($_SESSION['display_name']) ? (string) $_SESSION['display_name'] : null;
}

function loginUser(int $id, string $username, string $displayName): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $id;
    $_SESSION['username'] = $username;
    $_SESSION['display_name'] = $displayName;
}

function logoutUser(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => $p['samesite'] ?: 'Lax',
        ]);
    }
    session_destroy();
}

/** A logged-out visitor is sent to /login. */
function requireLogin(): void
{
    if (currentUserId() === null) {
        redirect('/login');
    }
}
