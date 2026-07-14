<?php

declare(strict_types=1);

namespace App\Exceptions;

final class InvalidWebhookSignatureException extends ApiException
{
    public function __construct(string $message = 'The payment webhook signature is invalid.')
    {
        parent::__construct('INVALID_WEBHOOK_SIGNATURE', $message, 401);
    }
}
