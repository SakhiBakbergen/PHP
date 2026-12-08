<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Credits;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CreditsTest extends TestCase
{
    public function testAcceptsMinimum(): void
    {
        self::assertSame(1, Credits::validate(1));
    }

    public function testAcceptsMaximum(): void
    {
        self::assertSame(15, Credits::validate(15));
    }

    public function testAcceptsTypicalValue(): void
    {
        self::assertSame(5, Credits::validate(5));
    }

    #[DataProvider('invalidValues')]
    public function testRejectsOutOfRange(int $value): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid credits');
        Credits::validate($value);
    }

    /** @return array<string,array{int}> */
    public static function invalidValues(): array
    {
        return ['zero' => [0], 'sixteen' => [16], 'negative' => [-1], 'huge' => [PHP_INT_MAX]];
    }
}
