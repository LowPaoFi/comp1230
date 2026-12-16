<?php
declare(strict_types=1);

/** Escape a value for HTML text or an attribute. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** An address inside this site, e.g. url('/groups/5'). BASE is the folder of the copy. */
function url(string $path = '/'): string
{
    return BASE . ($path === '' ? '/' : $path);
}

/** Redirect (303) to a route and stop. */
function redirect(string $path): void
{
    header('Location: ' . url($path), true, 303);
    exit;
}

/** A text field from the form, trimmed. Anything that is not a string becomes ''. */
function input(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

/** Write one info/warning line to the log, with named values only. */
function logEvent(string $level, string $event, array $context = []): void
{
    App\ErrorHandler::log($level, $event, $context);
}

function addFlashError(string $message): void
{
    $_SESSION['flash_errors'][] = $message;
}

/** @return string[] */
function takeFlashErrors(): array
{
    $messages = $_SESSION['flash_errors'] ?? [];
    unset($_SESSION['flash_errors']);
    return is_array($messages) ? $messages : [];
}
