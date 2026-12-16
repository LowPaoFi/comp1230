<?php
declare(strict_types=1);

/** One token per session, made with random_bytes and kept in $_SESSION['csrf']. */
function csrfToken(): string
{
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** The hidden field every POST form must contain. */
function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}

/**
 * Called once for every POST, from bootstrap.php, before anything else happens.
 * A missing or wrong token: log it, answer 403 and stop.
 */
function requireCsrf(): void
{
    $sent = $_POST['csrf'] ?? '';
    $known = $_SESSION['csrf'] ?? '';

    if (is_string($sent) && is_string($known) && $known !== '' && hash_equals($known, $sent)) {
        return;
    }

    logEvent('warning', 'form token refused');
    App\Controllers\ErrorController::forbidden('This form could not be verified. Go back, reload the page and try again.');
    exit;
}
