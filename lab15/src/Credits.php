<?php
declare(strict_types=1);

namespace App;

/** Числовое поле варианта 1: credits, диапазон 1–15. */
final class Credits
{
    public const MIN = 1;
    public const MAX = 15;

    public static function validate(int $value): int
    {
        if ($value < self::MIN || $value > self::MAX) {
            throw new \InvalidArgumentException('Invalid credits');
        }
        return $value;
    }
}
