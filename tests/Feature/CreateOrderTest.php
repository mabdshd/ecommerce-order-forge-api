<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class CreateOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user, ['orders:read', 'orders:write']);

        $this->product = Product::factory()->create([
            'price_minor' => 1500,
            'currency' => 'USD',
        ]);

        InventoryItem::query()->create([
            'product_id' => $this->product->getKey(),
            'available_quantity' => 10,
            'reserved_quantity' => 0,
            'version' => 0,
        ]);
    }

    public function test_an_order_reserves_inventory_and_is_created_once(): void
    {
        $payload = ['items' => [['product_id' => $this->product->getKey(), 'quantity' => 2]]];

        $first = $this->withHeader('Idempotency-Key', 'checkout-001')
            ->postJson('/api/v1/orders', $payload);

        $first->assertCreated()
            ->assertHeader('Idempotency-Replayed', 'false')
            ->assertJsonPath('data.status', 'pending_payment')
            ->assertJsonPath('data.total.amount_minor', 3000);

        $orderId = $first->json('data.id');

        $this->withHeader('Idempotency-Key', 'checkout-001')
            ->postJson('/api/v1/orders', $payload)
            ->assertOk()
            ->assertHeader('Idempotency-Replayed', 'true')
            ->assertJsonPath('data.id', $orderId);

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('inventory_items', [
            'product_id' => $this->product->getKey(),
            'reserved_quantity' => 2,
        ]);
    }

    public function test_an_idempotency_key_cannot_be_reused_for_another_payload(): void
    {
        $this->withHeader('Idempotency-Key', 'checkout-002')->postJson('/api/v1/orders', [
            'items' => [['product_id' => $this->product->getKey(), 'quantity' => 1]],
        ])->assertCreated();

        $this->withHeader('Idempotency-Key', 'checkout-002')->postJson('/api/v1/orders', [
            'items' => [['product_id' => $this->product->getKey(), 'quantity' => 2]],
        ])->assertConflict()
            ->assertJsonPath('error.code', 'IDEMPOTENCY_KEY_REUSED');
    }

    public function test_inventory_cannot_be_over_reserved(): void
    {
        InventoryItem::query()->where('product_id', $this->product->getKey())->update([
            'available_quantity' => 1,
        ]);

        $this->withHeader('Idempotency-Key', 'checkout-003')->postJson('/api/v1/orders', [
            'items' => [['product_id' => $this->product->getKey(), 'quantity' => 2]],
        ])->assertConflict()
            ->assertJsonPath('error.code', 'INSUFFICIENT_INVENTORY');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('inventory_items', [
            'product_id' => $this->product->getKey(),
            'reserved_quantity' => 0,
        ]);
    }

    public function test_the_idempotency_header_is_required(): void
    {
        $this->postJson('/api/v1/orders', [
            'items' => [['product_id' => $this->product->getKey(), 'quantity' => 1]],
        ])->assertUnprocessable()
            ->assertJsonPath('error.code', 'VALIDATION_FAILED');
    }
}
