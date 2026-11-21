<?php
declare(strict_types=1);

namespace App\Support;

final class Html
{
    public static function e(string|int|null $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
