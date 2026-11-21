<?php
declare(strict_types=1);

namespace App\Repository;

use App\Exception\DuplicateIsbnException;
use App\Exception\NoCopiesException;
use App\Exception\NotFoundException;
use PDO;
use PDOException;

final readonly class BookRepository
{
    private const SORT_ALLOWLIST = ['title', 'isbn', 'author', 'copies', 'created_at'];

    public function __construct(private PDO $pdo)
    {
    }

    public function create(array $data): int
    {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO books (isbn, title, author, copies)
                 VALUES (:isbn, :title, :author, :copies)'
            );
            $stmt->execute($data);
        } catch (PDOException $e) {
            $this->rethrowDuplicate($e);
        }
        return (int) $this->pdo->lastInsertId();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, isbn, title, author, copies, created_at, updated_at
             FROM books WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function findAll(
        string $search = '',
        string $sort = 'title',
        int $limit = 20,
        int $offset = 0,
    ): array {
        if (!in_array($sort, self::SORT_ALLOWLIST, true)) {
            $sort = 'title';
        }

        // Столбец в ORDER BY выбран из allowlist, поэтому подстановка безопасна.
        // При ATTR_EMULATE_PREPARES=false один именованный placeholder
        // нельзя использовать дважды, поэтому :s_title, :s_author, :s_isbn.
        $sql = "SELECT id, isbn, title, author, copies
                FROM books
                WHERE title LIKE :s_title OR author LIKE :s_author OR isbn LIKE :s_isbn
                ORDER BY $sort, id
                LIMIT :limit OFFSET :offset";

        $like = $this->like($search);
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue('s_title', $like, PDO::PARAM_STR);
        $stmt->bindValue('s_author', $like, PDO::PARAM_STR);
        $stmt->bindValue('s_isbn', $like, PDO::PARAM_STR);
        $stmt->bindValue('limit', max(1, min($limit, 100)), PDO::PARAM_INT);
        $stmt->bindValue('offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function count(string $search = ''): int
    {
        $like = $this->like($search);
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM books
             WHERE title LIKE :s_title OR author LIKE :s_author OR isbn LIKE :s_isbn'
        );
        $stmt->execute(['s_title' => $like, 's_author' => $like, 's_isbn' => $like]);
        return (int) $stmt->fetchColumn();
    }

    public function update(int $id, array $data): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE books
                 SET isbn = :isbn, title = :title, author = :author, copies = :copies
                 WHERE id = :id'
            );
            $stmt->execute(['id' => $id] + $data);
        } catch (PDOException $e) {
            $this->rethrowDuplicate($e);
        }
        // rowCount = 0 может означать «значения не изменились», поэтому проверяем существование
        return $this->find($id) !== null;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM books WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() === 1;
    }

    /**
     * Составная операция: уменьшить число экземпляров и записать выдачу в журнал.
     * Обе операции применяются вместе или не применяются вообще.
     */
    public function issueWithLog(int $id, string $reader, string $action = 'issued'): void
    {
        try {
            $this->pdo->beginTransaction();

            $update = $this->pdo->prepare(
                'UPDATE books SET copies = copies - 1 WHERE id = :id AND copies > 0'
            );
            $update->execute(['id' => $id]);

            if ($update->rowCount() !== 1) {
                throw $this->find($id) === null
                    ? new NotFoundException('Book not found')
                    : new NoCopiesException('No copies available');
            }

            $log = $this->pdo->prepare(
                'INSERT INTO loan_log (book_id, reader, action)
                 VALUES (:book_id, :reader, :action)'
            );
            $log->execute(['book_id' => $id, 'reader' => $reader, 'action' => $action]);

            $this->pdo->commit();
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function loansFor(int $bookId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT reader, action, created_at FROM loan_log
             WHERE book_id = :id ORDER BY id DESC LIMIT 20'
        );
        $stmt->execute(['id' => $bookId]);
        return $stmt->fetchAll();
    }

    private function like(string $search): string
    {
        return '%' . addcslashes($search, '%_\\') . '%';
    }

    private function rethrowDuplicate(PDOException $e): never
    {
        if (($e->errorInfo[1] ?? null) === 1062) {
            throw new DuplicateIsbnException('Duplicate ISBN', 0, $e);
        }
        throw $e;
    }
}
