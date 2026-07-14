<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Order */
final class OrderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'status' => $this->status->value,
            'subtotal' => [
                'amount_minor' => $this->subtotal_minor,
                'currency' => $this->currency,
            ],
            'total' => [
                'amount_minor' => $this->total_minor,
                'currency' => $this->currency,
            ],
            'items' => $this->whenLoaded('lines', fn () => $this->lines->map(fn ($line): array => [
                'product_id' => $line->product_id,
                'sku' => $line->sku,
                'name' => $line->name,
                'unit_price_minor' => $line->unit_price_minor,
                'quantity' => $line->quantity,
                'line_total_minor' => $line->line_total_minor,
            ])->values()),
            'payment' => $this->whenLoaded('payment', fn () => $this->payment === null ? null : new PaymentResource($this->payment)),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
