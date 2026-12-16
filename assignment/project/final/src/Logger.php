<?php
declare(strict_types=1);

namespace App;

/**
 * Writes one line per event to logs/app.log:
 *   date <TAB> LEVEL <TAB> request id <TAB> event <TAB> context as a JSON object
 * When the file cannot be written, the line goes to PHP's own log.
 */
final class Logger
{
    private const LEVELS = ['debug' => 0, 'info' => 1, 'warning' => 2, 'error' => 3];

    public function __construct(
        private string $path,
        private string $minLevel,
        private string $requestId
    ) {
    }

    /** @param array<string,mixed> $context named values only, chosen one by one by the caller */
    public function log(string $level, string $event, array $context = []): void
    {
        if (!isset(self::LEVELS[$level])) {
            $level = 'error';
        }
        if (self::LEVELS[$level] < (self::LEVELS[$this->minLevel] ?? 0)) {
            return;
        }

        $json = json_encode(
            $context === [] ? new \stdClass() : $context,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
        $event = (string) preg_replace('/\s+/', ' ', $event);

        $line = implode("\t", [
            date('c'),
            strtoupper($level),
            $this->requestId,
            $event,
            $json === false ? '{}' : $json,
        ]) . "\n";

        // The @ keeps a missing folder from raising a warning; we check the result ourselves.
        if (@file_put_contents($this->path, $line, FILE_APPEND | LOCK_EX) === false) {
            error_log(rtrim($line));
        }
    }
}
