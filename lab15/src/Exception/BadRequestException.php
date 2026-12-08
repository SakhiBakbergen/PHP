<?php
declare(strict_types=1);

namespace App\Exception;

/** 400 / 415 и т.п. — ошибки уровня HTTP-запроса. */
final class BadRequestException extends \RuntimeException
{
    public function __construct(string $message, public readonly int $status = 400, public readonly string $problem = 'bad_request')
    {
        parent::__construct($message);
    }
}
