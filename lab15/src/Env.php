<?php
declare(strict_types=1);

namespace App;

/** PHP сам не читает .env, поэтому делаем минимальный загрузчик. Окружение процесса важнее файла. */
final class Env
{
    public static function load(string $file): void
    {
        if (!is_file($file) || !is_readable($file)) {
            return;
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$name, $value] = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[-1] === $value[0]) {
                $value = substr($value, 1, -1);
            }
            if ($name === '' || getenv($name) !== false) {
                continue;
            }
            putenv("$name=$value");
            $_ENV[$name] = $value;
        }
    }

    public static function get(string $name, ?string $default = null): ?string
    {
        $value = getenv($name);
        return $value === false ? $default : $value;
    }

    public static function require(string $name): string
    {
        $value = self::get($name);
        if ($value === null || $value === '') {
            throw new \RuntimeException("Missing environment variable: $name");
        }
        return $value;
    }
}
