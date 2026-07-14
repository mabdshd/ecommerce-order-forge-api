<?php

declare(strict_types=1);

namespace App\Domain\Orders\Enums;

enum OrderStatus: string
{
    case Draft = 'draft';
    case PendingPayment = 'pending_payment';
    case Confirmed = 'confirmed';
    case PaymentFailed = 'payment_failed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
}
