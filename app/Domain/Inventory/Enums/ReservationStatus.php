<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Enums;

enum ReservationStatus: string
{
    case Active = 'active';
    case Committed = 'committed';
    case Released = 'released';
    case Expired = 'expired';
}
