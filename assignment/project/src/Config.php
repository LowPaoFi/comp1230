<?php
declare(strict_types=1);

namespace App;

/**
 * Reads and checks the settings. The file is chosen from a fixed list by the word in
 * config/environment. Every error names a file or a key, never a value.
 */
final class Config
{
    private const FILES = [
        'development' => 'development.ini',
        'production'  => 'production.ini',
    ];

    /** section => key => type (string, bool, or a list of allowed words) */
    private const RULES = [
        'database' => ['host' => 'string', 'name' => 'string', 'user' => 'string', 'password' => 'string'],
        'errors'   => [
            'mode'      => ['development', 'production'],
            'log_file'  => 'string',
            'log_level' => ['debug', 'info', 'warning', 'error'],
        ],
        'app'      => ['host' => 'string', 'https' => 'bool'],
    ];

    /** @var array<string,array<string,mixed>> */
    private static array $values = [];
    private static string $environment = '';

    public static function load(string $root): void
    {
        $envFile = $root . '/config/environment';
        $word = is_file($envFile) ? trim((string) file_get_contents($envFile)) : '';
        if ($word === '') {
            throw new SetupError('config/environment is missing or empty');
        }
        if (!isset(self::FILES[$word])) {
            throw new SetupError('config/environment must hold development or production');
        }

        $name = self::FILES[$word];
        $path = $root . '/config/' . $name;
        if (!is_file($path)) {
            throw new SetupError("config/$name is missing");
        }

        $data = @parse_ini_file($path, true, INI_SCANNER_TYPED);
        if (!is_array($data)) {
            throw new SetupError("config/$name could not be read");
        }

        foreach (self::RULES as $section => $keys) {
            if (!isset($data[$section]) || !is_array($data[$section])) {
                throw new SetupError("config/$name: section [$section] is missing");
            }
            foreach ($keys as $key => $type) {
                if (!array_key_exists($key, $data[$section])) {
                    throw new SetupError("config/$name: [$section] $key is missing");
                }
                self::checkType($name, $section, $key, $type, $data[$section][$key]);
            }
        }

        $logFile = (string) $data['errors']['log_file'];
        if (str_contains($logFile, '/') || str_contains($logFile, '\\')) {
            throw new SetupError("config/$name: [errors] log_file must be a file name only");
        }

        if ($word === 'production') {
            if ($data['errors']['mode'] !== 'production') {
                throw new SetupError("config/$name: [errors] mode must be production");
            }
            if ($data['app']['https'] !== true) {
                throw new SetupError("config/$name: [app] https must be true");
            }
        }

        self::$values = $data;
        self::$environment = $word;
    }

    /** @param string|array<int,string> $type */
    private static function checkType(string $file, string $section, string $key, $type, mixed $value): void
    {
        $ok = match (true) {
            $type === 'string' => is_string($value) && $value !== '',
            $type === 'bool'   => is_bool($value),
            is_array($type)    => is_string($value) && in_array($value, $type, true),
            default            => false,
        };
        if (!$ok) {
            throw new SetupError("config/$file: [$section] $key has the wrong type or an unknown value");
        }
    }

    public static function get(string $section, string $key): mixed
    {
        if (!isset(self::$values[$section]) || !array_key_exists($key, self::$values[$section])) {
            throw new SetupError("setting [$section] $key was asked for before the settings were loaded");
        }
        return self::$values[$section][$key];
    }

    public static function environment(): string
    {
        return self::$environment;
    }
}
