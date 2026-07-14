<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class InventoryItem extends Model
{
    /** @var list<string> */
    protected $fillable = ['product_id', 'available_quantity', 'reserved_quantity', 'version'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'available_quantity' => 'integer',
            'reserved_quantity' => 'integer',
            'version' => 'integer',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function sellableQuantity(): int
    {
        return max(0, $this->available_quantity - $this->reserved_quantity);
    }
}
