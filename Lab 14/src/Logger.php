<?php
declare(strict_types=1);

namespace App;

/** JSON-журнал: без тела запроса, SQL, текста исключений и секретов. */
final class Logger
{
    public function __construct(private string $file) {}

    public function log(string $level, string $event, array $context = []): void
    {
        $line = json_encode(
            ['time' => gmdate('c'), 'level' => $level, 'event' => $event] + $context,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        if ($line !== false) {
            @file_put_contents($this->file, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
        }
    }
}
