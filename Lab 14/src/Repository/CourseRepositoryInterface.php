<?php
declare(strict_types=1);

namespace App\Repository;

interface CourseRepositoryInterface
{
    public function all(int $limit, int $offset): array;
    public function find(int $id): ?array;
    /** @throws DuplicateCodeException */
    public function create(array $data): array;
    /** @throws DuplicateCodeException */
    public function update(int $id, array $data): array;
    public function delete(int $id): void;
}
