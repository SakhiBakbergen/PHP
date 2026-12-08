<?php
declare(strict_types=1);

namespace App;

interface CourseRepositoryInterface
{
    /** @return list<array<string,mixed>> */
    public function list(int $limit, int $offset): array;

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array;

    /** @param array<string,mixed> $data @return array<string,mixed> */
    public function create(array $data): array;

    /** @param array<string,mixed> $data */
    public function update(int $id, array $data): bool;

    public function delete(int $id): bool;
}
