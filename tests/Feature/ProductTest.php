<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_products_include_sellable_inventory(): void
    {
        $product = Product::factory()->create(['price_minor' => 2500]);
        InventoryItem::query()->create([
            'product_id' => $product->getKey(),
            'available_quantity' => 10,
            'reserved_quantity' => 3,
            'version' => 0,
        ]);

        $this->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonPath('data.0.id', $product->getKey())
            ->assertJsonPath('data.0.available_quantity', 7)
            ->assertJsonPath('data.0.price.amount_minor', 2500);
    }
}
