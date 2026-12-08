<?php
declare(strict_types=1);

namespace App;

use App\Exception\BadRequestException;

final class Request
{
    /** @param array<string,string> $query */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query,
        public readonly string $contentType,
        public readonly string $body,
    ) {
    }

    public static function fromGlobals(): self
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            rtrim($path, '/') ?: '/',
            array_map('strval', array_filter($_GET, 'is_string')),
            $type,
            (string) file_get_contents('php://input'),
        );
    }

    /** @return array<string,mixed> */
    public function json(): array
    {
        if ($this->contentType !== 'application/json') {
            throw new BadRequestException('Content-Type must be application/json', 415, 'unsupported_media_type');
        }
        try {
            $data = json_decode($this->body, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new BadRequestException('Malformed JSON body', 400, 'invalid_json');
        }
        if (!is_array($data) || ($data !== [] && array_is_list($data))) {
            throw new BadRequestException('JSON object expected', 400, 'invalid_json');
        }
        return $data;
    }

    public function intQuery(string $name, int $default): int
    {
        if (!isset($this->query[$name])) {
            return $default;
        }
        if (preg_match('/^-?\d{1,9}$/', $this->query[$name]) !== 1) {
            throw new Exception\ValidationException([$name => 'Должно быть целым числом']);
        }
        return (int) $this->query[$name];
    }
}
