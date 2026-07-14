<?php

declare(strict_types=1);

namespace App\Domain\Payments\Enums;

enum PaymentStatus: string
{
    case Created = 'created';
    case Processing = 'processing';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
}
