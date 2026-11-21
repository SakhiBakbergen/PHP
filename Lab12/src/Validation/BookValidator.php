<?php
declare(strict_types=1);

namespace App\Validation;

final class BookValidator
{
    /** @return array{data: array<string, mixed>, errors: array<string, string>} */
    public function validate(array $input): array
    {
        $isbn = strtoupper(str_replace(['-', ' '], '', trim((string) ($input['isbn'] ?? ''))));
        $title = trim((string) ($input['title'] ?? ''));
        $author = trim((string) ($input['author'] ?? ''));
        $copies = filter_var($input['copies'] ?? null, FILTER_VALIDATE_INT);

        $errors = [];

        if (!preg_match('/^(?:[0-9]{13}|[0-9]{9}[0-9X])$/', $isbn)) {
            $errors['isbn'] = 'ISBN: 10 или 13 символов (дефисы допускаются), например 978-5-17-090000-1.';
        }
        if ($title === '' || mb_strlen($title) > 180) {
            $errors['title'] = 'Название обязательно, максимум 180 символов.';
        }
        if ($author === '' || mb_strlen($author) > 120) {
            $errors['author'] = 'Автор обязателен, максимум 120 символов.';
        }
        if ($copies === false || $copies < 0 || $copies > 1000) {
            $errors['copies'] = 'Экземпляры: целое число от 0 до 1000.';
        }

        return [
            'data' => [
                'isbn' => $isbn,
                'title' => $title,
                'author' => $author,
                'copies' => $copies === false ? 0 : $copies,
            ],
            'errors' => $errors,
        ];
    }

    public function validateReader(string $reader): ?string
    {
        $reader = trim($reader);
        if ($reader === '' || mb_strlen($reader) > 100) {
            return 'Имя читателя обязательно, максимум 100 символов.';
        }
        return null;
    }
}
