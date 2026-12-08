<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\CourseValidator;
use App\Exception\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CourseValidatorTest extends TestCase
{
    public function testValidInputIsNormalized(): void
    {
        $r = (new CourseValidator())->validate(['code' => 'CS101', 'title' => '  Базы данных ', 'credits' => 5]);
        self::assertSame(['code' => 'CS101', 'title' => 'Базы данных', 'credits' => 5], $r);
    }

    #[DataProvider('badCredits')]
    public function testRejectsBadCreditsOnJsonBoundary(mixed $credits): void
    {
        try {
            (new CourseValidator())->validate(['code' => 'CS101', 'title' => 'X', 'credits' => $credits]);
            self::fail('ValidationException expected');
        } catch (ValidationException $e) {
            self::assertSame(['credits'], array_keys($e->fields));
        }
    }

    /** @return array<string,array{mixed}> */
    public static function badCredits(): array
    {
        return ['string' => ['5'], 'null' => [null], 'array' => [[5]], 'float' => [5.0], 'zero' => [0], 'sixteen' => [16]];
    }

    public function testRejectsEmptyTitle(): void
    {
        $this->expectException(ValidationException::class);
        (new CourseValidator())->validate(['code' => 'CS101', 'title' => '   ', 'credits' => 5]);
    }

    #[DataProvider('badCodes')]
    public function testRejectsBadCode(mixed $code): void
    {
        try {
            (new CourseValidator())->validate(['code' => $code, 'title' => 'X', 'credits' => 5]);
            self::fail('ValidationException expected');
        } catch (ValidationException $e) {
            self::assertArrayHasKey('code', $e->fields);
        }
    }

    /** @return array<string,array{mixed}> */
    public static function badCodes(): array
    {
        return ['lowercase' => ['cs101'], 'no digits' => ['CS'], 'too long' => ['ABCDE12345'], 'int' => [101], 'missing' => [null]];
    }

    public function testCollectsAllFieldErrors(): void
    {
        try {
            (new CourseValidator())->validate([]);
            self::fail('ValidationException expected');
        } catch (ValidationException $e) {
            self::assertEqualsCanonicalizing(['code', 'title', 'credits'], array_keys($e->fields));
        }
    }
}
