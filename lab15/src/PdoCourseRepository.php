<?php
declare(strict_types=1);

namespace App;

use App\Exception\DuplicateCodeException;
use PDO;
use PDOException;

final class PdoCourseRepository implements CourseRepositoryInterface
{
    private const COLUMNS = 'id, code, title, credits, description'; // явный список, без SELECT *

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function list(int $limit, int $offset): array
    {
        $stmt = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM courses ORDER BY title, id LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return array_map([$this, 'normalize'], $stmt->fetchAll());
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM courses WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row === false ? null : $this->normalize($row);
    }

    public function create(array $data): array
    {
        try {
            $stmt = $this->pdo->prepare('INSERT INTO courses (code, title, credits, description) VALUES (:code, :title, :credits, :description)');
            $stmt->bindValue(':code', $data['code']);
            $stmt->bindValue(':title', $data['title']);
            $stmt->bindValue(':credits', $data['credits'], PDO::PARAM_INT);
            $stmt->bindValue(':description', $data['description'] ?? null);
            $stmt->execute();
        } catch (PDOException $e) {
            throw $this->translate($e);
        }
        $created = $this->find((int) $this->pdo->lastInsertId());
        if ($created === null) {
            throw new \RuntimeException('Created row not found');
        }
        return $created;
    }

    public function update(int $id, array $data): bool
    {
        try {
            $stmt = $this->pdo->prepare('UPDATE courses SET code = :code, title = :title, credits = :credits, description = :description WHERE id = :id');
            $stmt->bindValue(':code', $data['code']);
            $stmt->bindValue(':title', $data['title']);
            $stmt->bindValue(':credits', $data['credits'], PDO::PARAM_INT);
            $stmt->bindValue(':description', $data['description'] ?? null);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
        } catch (PDOException $e) {
            throw $this->translate($e);
        }
        // MYSQL_ATTR_FOUND_ROWS=true: rowCount() = число НАЙДЕННЫХ строк, даже если значения не изменились
        return $stmt->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM courses WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    /** @param array<string,mixed> $row @return array<string,mixed> */
    private function normalize(array $row): array
    {
        $row['id'] = (int) $row['id'];
        $row['credits'] = (int) $row['credits'];
        return $row;
    }

    private function translate(PDOException $e): \Throwable
    {
        if (($e->errorInfo[1] ?? null) === 1062) {
            return new DuplicateCodeException('Course code already exists', 0, $e);
        }
        return $e;
    }
}
