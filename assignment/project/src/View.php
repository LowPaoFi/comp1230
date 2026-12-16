<?php
declare(strict_types=1);

namespace App;

/** Prints a view inside views/layout.php. Views only print; they never query or decide. */
final class View
{
    /** @param array<string,mixed> $data */
    public static function render(string $view, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        $content = self::capture($view, $data);
        echo self::capture('layout', $data + [
            'content'  => $content,
            'userName' => currentUserName(),
            'flash'    => takeFlashErrors(),
        ]);
    }

    /** @param array<string,mixed> $data */
    public static function partial(string $partial, array $data = []): void
    {
        echo self::capture('partials/' . $partial, $data);
    }

    /** @param array<string,mixed> $data */
    private static function capture(string $view, array $data): string
    {
        $file = ROOT . '/views/' . $view . '.php';
        $run = static function () use ($file, $data): string {
            extract($data, EXTR_SKIP);
            ob_start();
            try {
                include $file;
            } finally {
                $html = (string) ob_get_clean();
            }
            return $html;
        };
        return $run();
    }
}
