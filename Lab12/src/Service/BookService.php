<?php
declare(strict_types=1);

namespace App\Service;

use App\Exception\NotFoundException;
use App\Repository\BookRepository;
use App\Validation\BookValidator;

final readonly class BookService
{
    public function __construct(
        private BookRepository $repo,
        private BookValidator $validator,
    ) {
    }

    /** @return array{id: ?int, data: array, errors: array} */
    public function create(array $input): array
    {
        ['data' => $data, 'errors' => $errors] = $this->validator->validate($input);
        if ($errors !== []) {
            return ['id' => null, 'data' => $data, 'errors' => $errors];
        }
        return ['id' => $this->repo->create($data), 'data' => $data, 'errors' => []];
    }

    /** @return array{data: array, errors: array} */
    public function update(int $id, array $input): array
    {
        ['data' => $data, 'errors' => $errors] = $this->validator->validate($input);
        if ($errors !== []) {
            return ['data' => $data, 'errors' => $errors];
        }
        if (!$this->repo->update($id, $data)) {
            throw new NotFoundException('Book not found');
        }
        return ['data' => $data, 'errors' => []];
    }

    public function delete(int $id): void
    {
        if (!$this->repo->delete($id)) {
            throw new NotFoundException('Book not found');
        }
    }

    /** @return ?string сообщение об ошибке валидации */
    public function issue(int $id, string $reader): ?string
    {
        $error = $this->validator->validateReader($reader);
        if ($error !== null) {
            return $error;
        }
        $this->repo->issueWithLog($id, trim($reader));
        return null;
    }
}
