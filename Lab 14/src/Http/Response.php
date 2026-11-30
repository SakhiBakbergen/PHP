<?php
declare(strict_types=1);

namespace App\Http;

final class Response
{
    public function __construct(
        public readonly int $status = 200,
        public readonly ?array $body = null,
        public readonly array $headers = [],
    ) {}

    public static function json(array $body, int $status = 200, array $headers = []): self
    {
        return new self($status, $body, $headers);
    }

    public static function noContent(): self
    {
        return new self(204);
    }

    public static function problem(int $status, string $code, array $errors, string $requestId, array $headers = []): self
    {
        $titles = [400 => 'Некорректный запрос', 404 => 'Не найдено', 405 => 'Метод не разрешён',
            409 => 'Конфликт состояния', 413 => 'Слишком большое тело', 415 => 'Неподдерживаемый тип содержимого',
            422 => 'Ошибка валидации', 500 => 'Внутренняя ошибка'];
        return new self($status, [
            'title' => $titles[$status] ?? 'Ошибка',
            'status' => $status,
            'code' => $code,
            'errors' => $errors,
            'request_id' => $requestId,
        ], $headers + ['Content-Type' => 'application/problem+json; charset=UTF-8']);
    }

    /** JSON кодируется ДО отправки заголовков. */
    public function send(): void
    {
        $json = $this->body === null
            ? null
            : json_encode($this->body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        http_response_code($this->status);
        if ($json !== null) {
            header('Content-Type: application/json; charset=UTF-8');
        } else {
            header_remove('Content-Type');
        }
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        if ($json !== null) {
            echo $json;
        }
    }
}
