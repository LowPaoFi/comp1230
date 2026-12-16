<?php
declare(strict_types=1);

namespace App\Controllers;

use App\View;

/** The "not found" and 403 pages. These are visitor errors: handled here, not thrown. */
final class ErrorController
{
    public static function notFound(): void
    {
        View::render('errors/404', ['title' => 'Not found'], 404);
    }

    public static function forbidden(string $message): void
    {
        View::render('errors/403', ['title' => 'Forbidden', 'message' => $message], 403);
    }
}
