<?php

declare(strict_types=1);

namespace App\Contracts\Payments;

use App\Models\Payment;

interface PaymentGateway
{
    /**
     * Create or return the provider-side payment reference.
     *
     * Implementations must treat the local payment public ID as an
     * idempotency key because this method may be retried.
     */
    public function createPayment(Payment $payment): string;
}
