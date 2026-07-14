<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Product */
final class ProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'description' => $this->description,
            'price' => [
                'amount_minor' => $this->price_minor,
                'currency' => $this->currency,
            ],
            'available_quantity' => $this->whenLoaded(
                'inventory',
                fn (): int => $this->inventory?->sellableQuantity() ?? 0,
            ),
        ];
    }
}
