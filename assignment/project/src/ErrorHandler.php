<?php
declare(strict_types=1);

namespace App;

/**
 * The three handlers (errors, uncaught exceptions, fatal errors at shutdown).
 * They LOG every failure they receive. If the headers are not sent yet and the app's
 * output buffers can be removed, they also replace the response with a short error page
 * (HTML) or a JSON error (for /api/...). In production the visitor sees only a sentence
 * and the request ID.
 */
final class ErrorHandler
{
    private static string $requestId = '';
    private static bool $isJson = false;
    private static string $mode = 'production';   // until the settings are read
    private static ?Logger $logger = null;
    private static int $bufferLevel = 0;
    private static bool $handled = false;

    public static function register(string $requestId, bool $isJson): void
    {
        self::$requestId = $requestId;
        self::$isJson = $isJson;

        header('X-Request-Id: ' . $requestId);
        ob_start();
        self::$bufferLevel = ob_get_level();

        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    public static function configure(string $mode, Logger $logger): void
    {
        self::$mode = $mode;
        self::$logger = $logger;
    }

    public static function requestId(): string
    {
        return self::$requestId;
    }

    /** @param array<string,mixed> $context */
    public static function log(string $level, string $event, array $context = []): void
    {
        if (self::$logger !== null) {
            self::$logger->log($level, $event, $context);
            return;
        }
        // Settings not read yet (or failed): PHP's own log.
        $json = json_encode($context === [] ? new \stdClass() : $context, JSON_INVALID_UTF8_SUBSTITUTE);
        error_log(strtoupper($level) . ' ' . self::$requestId . ' ' . $event . ' ' . $json);
    }

    public static function handleError(int $no, string $message, string $file, int $line): bool
    {
        if (!(error_reporting() & $no)) {
            return false;
        }
        if ($no === E_DEPRECATED || $no === E_USER_DEPRECATED) {
            return true;
        }
        throw new \ErrorException($message, 0, $no, $file, $line);
    }

    public static function handleException(\Throwable $e): void
    {
        if (self::$handled) {
            return;
        }
        self::$handled = true;
        self::log('error', 'uncaught', self::exceptionContext($e));
        self::respond($e instanceof DatabaseUnavailable ? 503 : 500, $e);
    }

    public static function handleShutdown(): void
    {
        $last = error_get_last();
        $fatal = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR];
        if ($last === null || !in_array($last['type'], $fatal, true) || self::$handled) {
            return;
        }
        self::$handled = true;

        $context = ['type' => $last['type'], 'file' => $last['file'], 'line' => $last['line']];
        if (self::$mode !== 'production') {
            $context['message'] = $last['message'];
        }
        self::log('error', 'fatal', $context);
        self::respond(500, null);
    }

    /**
     * Named values only. No message and no trace in production, except the message of
     * SetupError (our own text, it names a setting and never its value).
     *
     * @return array<string,mixed>
     */
    private static function exceptionContext(\Throwable $e): array
    {
        $context = ['class' => get_class($e), 'file' => $e->getFile(), 'line' => $e->getLine()];

        $pdo = $e instanceof \PDOException ? $e
            : ($e->getPrevious() instanceof \PDOException ? $e->getPrevious() : null);
        if ($pdo !== null) {
            $info = $pdo->errorInfo;
            $code = $pdo->getCode();
            $context['sqlstate'] = $info[0] ?? (is_string($code) && preg_match('/^[0-9A-Z]{5}$/', $code) ? $code : null);
            $context['driver_code'] = $info[1] ?? (is_int($code) ? $code : null);
        }
        if ($e->getPrevious() !== null) {
            $context['previous_class'] = get_class($e->getPrevious());
        }
        if ($e instanceof SetupError) {
            $context['message'] = $e->getMessage();
        }
        if (self::$mode !== 'production') {
            $context['message'] = $e->getMessage();
            $context['trace'] = $e->getTraceAsString();
        }
        return $context;
    }

    private static function respond(int $status, ?\Throwable $e): void
    {
        if (headers_sent() || ob_get_level() < self::$bufferLevel) {
            return; // cannot replace the response; the failure is already logged
        }
        while (ob_get_level() >= self::$bufferLevel) {
            ob_end_clean();
        }

        header_remove();
        http_response_code($status);
        header('X-Request-Id: ' . self::$requestId);

        $message = $status === 503
            ? 'Study Group Finder is not available at the moment.'
            : 'Something went wrong on our side.';

        if (self::$isJson) {
            header('Content-Type: application/json');
            echo json_encode(['error' => ['message' => $message]]);
            return;
        }

        header('Content-Type: text/html; charset=utf-8');
        $h = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>' . $h($message) . '</title></head><body>';
        echo '<h1>' . $h($message) . '</h1>';
        echo '<p>If you report this problem, quote this code: ' . $h(self::$requestId) . '</p>';
        if (self::$mode !== 'production' && $e !== null) {
            echo '<pre>' . $h(get_class($e) . ': ' . $e->getMessage() . "\n" . $e->getTraceAsString()) . '</pre>';
        }
        echo '</body></html>';
    }
}
