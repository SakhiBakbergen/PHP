<?php
declare(strict_types=1);

namespace App\Http\Json;

use JsonException;
use stdClass;

final class JsonReader
{
    public const MAX_BYTES = 65536; // 64 KiB

    public static function read(): array
    {
        $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
        if ($type !== 'application/json') {
            throw new ApiException(415, 'unsupported_media_type');
        }

        if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > self::MAX_BYTES) {
            throw new ApiException(413, 'payload_too_large');
        }
        // Content-Length может отсутствовать или лгать: читаем с жёстким лимитом.
        $in = fopen('php://input', 'rb');
        $raw = $in === false ? false : stream_get_contents($in, self::MAX_BYTES + 1);
        if ($raw === false || trim($raw) === '') {
            throw new ApiException(400, 'empty_body');
        }
        if (strlen($raw) > self::MAX_BYTES) {
            throw new ApiException(413, 'payload_too_large');
        }

        try {
            $value = json_decode($raw, false, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new ApiException(400, 'invalid_json');
        }
        if (!$value instanceof stdClass) {
            throw new ApiException(400, 'object_required');
        }
        return get_object_vars($value);
    }
}
