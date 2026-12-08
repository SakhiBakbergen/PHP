<?php
declare(strict_types=1);

namespace App;

use App\Exception\NotFoundException;
use App\Exception\ValidationException;

final class CourseService
{
    public function __construct(
        private readonly CourseRepositoryInterface $repository,
        private readonly CourseValidator $validator,
    ) {
    }

    /** @return list<array<string,mixed>> */
    public function list(int $limit, int $offset): array
    {
        $errors = [];
        if ($limit < 1 || $limit > 100) {
            $errors['limit'] = 'limit: 1–100';
        }
        if ($offset < 0) {
            $errors['offset'] = 'offset >= 0';
        }
        if ($errors !== []) {
            throw new ValidationException($errors);
        }
        return $this->repository->list($limit, $offset);
    }

    /** @return array<string,mixed> */
    public function get(int $id): array
    {
        return $this->repository->find($id) ?? throw new NotFoundException('Course not found');
    }

    /** @param array<string,mixed> $input @return array<string,mixed> */
    public function create(array $input): array
    {
        return $this->repository->create($this->validator->validate($input));
    }

    /** @param array<string,mixed> $input @return array<string,mixed> */
    public function update(int $id, array $input): array
    {
        $data = $this->validator->validate($input);
        if (!$this->repository->update($id, $data)) {
            throw new NotFoundException('Course not found');
        }
        return $this->get($id);
    }

    public function delete(int $id): void
    {
        if (!$this->repository->delete($id)) {
            throw new NotFoundException('Course not found');
        }
    }
}
