<?php

declare(strict_types=1);

namespace App\Exceptions;

final class ConflictException extends ApiException
{
    /** @param array<string, mixed> $details */
    public function __construct(string $code, string $message, array $details = [])
    {
        parent::__construct($code, $message, 409, $details);
    }
}
