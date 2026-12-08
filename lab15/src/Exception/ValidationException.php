<?php
declare(strict_types=1);

namespace App\Exception;

final class ValidationException extends \RuntimeException
{
    /** @param array<string,string> $fields */
    public function __construct(public readonly array $fields)
    {
        parent::__construct('Validation failed');
    }
}
