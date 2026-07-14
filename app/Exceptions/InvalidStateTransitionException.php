<?php

declare(strict_types=1);

namespace App\Exceptions;

final class InvalidStateTransitionException extends ConflictException
{
    public function __construct(string $aggregate, string $from, string $to)
    {
        parent::__construct(
            'INVALID_STATE_TRANSITION',
            sprintf('%s cannot move from %s to %s.', $aggregate, $from, $to),
            ['aggregate' => $aggregate, 'from' => $from, 'to' => $to],
        );
    }
}
