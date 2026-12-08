<?php
declare(strict_types=1);

namespace App;

/** JSON-строки в storage/logs/app.log. Секреты, Authorization и cookie не пишем. */
final class Logger
{
    public function __construct(private readonly string $file)
    {
    }

    /** @param array<string,mixed> $context */
    public function log(string $level, array $context): void
    {
        $dir = dirname($this->file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $line = json_encode(['time' => gmdate('c'), 'level' => $level] + $context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        @file_put_contents($this->file, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
