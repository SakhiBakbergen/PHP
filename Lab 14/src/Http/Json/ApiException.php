<?php
declare(strict_types=1);

namespace App\Http\Json;

use RuntimeException;

final class ApiException extends RuntimeException
{
    public function __construct(
        public readonly int $status,
        public readonly string $apiCode,
        public readonly array $errors = [],
        public readonly array $headers = [],
    ) {
        parent::__construct($apiCode);
    }
}
