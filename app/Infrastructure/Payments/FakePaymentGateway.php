<?php

declare(strict_types=1);

namespace App\Infrastructure\Payments;

use App\Contracts\Payments\PaymentGateway;
use App\Models\Payment;

final class FakePaymentGateway implements PaymentGateway
{
    public function createPayment(Payment $payment): string
    {
        // Deterministic by design: repeated provider calls for the same local
        // payment produce the same reference, mirroring provider idempotency.
        return 'fake_'.strtolower($payment->public_id);
    }
}
