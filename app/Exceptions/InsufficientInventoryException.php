<?php

declare(strict_types=1);

namespace App\Exceptions;

final class InsufficientInventoryException extends ApiException
{
    public function __construct(int $productId, int $requested, int $available)
    {
        parent::__construct(
            'INSUFFICIENT_INVENTORY',
            'One or more products are no longer available in the requested quantity.',
            409,
            [
                'product_id' => $productId,
                'requested' => $requested,
                'available' => $available,
            ],
        );
    }
}
