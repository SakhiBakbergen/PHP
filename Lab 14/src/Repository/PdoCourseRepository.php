<?php
declare(strict_types=1);

namespace App\Repository;

use Closure;
use PDO;
use PDOException;

final class PdoCourseRepository implements CourseRepositoryInterface
{
    private ?PDO $pdo = null;

    /** @param Closure():PDO $factory Ленивое подключение: 404/405 не требуют БД. */
    public function __construct(private Closure $factory) {}

    private function pdo(): PDO
    {
        return $this->pdo ??= ($this->factory)();
    }

    public function all(int $limit, int $offset): array
    {
        $stmt = $this->pdo()->prepare('SELECT id, code, title, credits FROM courses ORDER BY id LIMIT :l OFFSET :o');
        $stmt->bindValue(':l', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':o', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return array_map([$this, 'normalize'], $stmt->fetchAll());
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo()->prepare('SELECT id, code, title, credits FROM courses WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $this->normalize($row);
    }

    public function create(array $data): array
    {
        try {
            $stmt = $this->pdo()->prepare(
                'INSERT INTO courses (code, title, credits) VALUES (:code, :title, :credits)'
            );
            $stmt->execute($data);
        } catch (PDOException $e) {
            throw $this->mapDuplicate($e);
        }
        return $this->find((int)$this->pdo()->lastInsertId());
    }

    public function update(int $id, array $data): array
    {
        // allow-list полей на стороне сервера
        $set = [];
        $params = ['id' => $id];
        foreach (['code', 'title', 'credits'] as $field) {
            if (array_key_exists($field, $data)) {
                $set[] = $field . ' = :' . $field;
                $params[$field] = $data[$field];
            }
        }
        if ($set !== []) {
            try {
                $this->pdo()->prepare('UPDATE courses SET ' . implode(', ', $set) . ' WHERE id = :id')
                    ->execute($params);
            } catch (PDOException $e) {
                throw $this->mapDuplicate($e);
            }
        }
        return $this->find($id);
    }

    public function delete(int $id): void
    {
        $this->pdo()->prepare('DELETE FROM courses WHERE id = :id')->execute(['id' => $id]);
    }

    /** Только duplicate key (SQLSTATE 23000 / код драйвера 1062) -> предметный конфликт; остальное -> 500. */
    private function mapDuplicate(PDOException $e): \Throwable
    {
        if ((string)$e->getCode() === '23000' && (int)($e->errorInfo[1] ?? 0) === 1062) {
            return new DuplicateCodeException('duplicate code', 0, $e);
        }
        return $e;
    }

    private function normalize(array $row): array
    {
        return [
            'id' => (int)$row['id'],
            'code' => (string)$row['code'],
            'title' => (string)$row['title'],
            'credits' => (int)$row['credits'],
        ];
    }
}
