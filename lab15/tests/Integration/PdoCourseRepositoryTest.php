<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Exception\DuplicateCodeException;
use App\PdoCourseRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class PdoCourseRepositoryTest extends TestCase
{
    private PDO $pdo;
    private PdoCourseRepository $repository;

    protected function setUp(): void
    {
        if (!TestConnection::isConfigured()) {
            self::markTestSkipped('TEST_DB_DSN не задан: интеграционные тесты пропущены');
        }
        $this->pdo = TestConnection::create();
        $this->pdo->beginTransaction();
        $this->repository = new PdoCourseRepository($this->pdo);
    }

    protected function tearDown(): void
    {
        if (isset($this->pdo) && $this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    /** I1: создать и прочитать по ID, типы нормализованы */
    public function testCreateAndFindNormalizesTypes(): void
    {
        $created = $this->repository->create(['code' => 'ITA101', 'title' => 'Базы данных', 'credits' => 5]);
        $found = $this->repository->find($created['id']);

        self::assertSame($created, $found);
        self::assertIsInt($found['id']);
        self::assertIsInt($found['credits']);
        self::assertSame('ITA101', $found['code']);
        self::assertSame('Базы данных', $found['title']);
        self::assertSame(5, $found['credits']);
    }

    /** I2: тот же code -> предметный конфликт, вторая запись не появилась */
    public function testDuplicateCodeRaisesDomainConflict(): void
    {
        $this->repository->create(['code' => 'ITA102', 'title' => 'A', 'credits' => 3]);
        try {
            $this->repository->create(['code' => 'ITA102', 'title' => 'B', 'credits' => 4]);
            self::fail('DuplicateCodeException expected');
        } catch (DuplicateCodeException) {
        }
        $count = (int) $this->pdo->query("SELECT COUNT(*) FROM courses WHERE code = 'ITA102'")->fetchColumn();
        self::assertSame(1, $count);
    }

    /** I3: обновление теми же значениями не даёт ложный 404 */
    public function testUpdateWithSameValuesIsFound(): void
    {
        $c = $this->repository->create(['code' => 'ITA103', 'title' => 'Сети', 'credits' => 6]);
        $ok = $this->repository->update($c['id'], ['code' => 'ITA103', 'title' => 'Сети', 'credits' => 6]);
        self::assertTrue($ok);
        self::assertFalse($this->repository->update(2147483000, ['code' => 'ZZZ999', 'title' => 'n', 'credits' => 1]));
    }
}
