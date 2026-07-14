<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Orders\CancelOrder;
use App\Actions\Orders\CreateOrder;
use App\Actions\Payments\InitiatePayment;
use App\Domain\Inventory\Enums\ReservationStatus;
use App\Domain\Orders\Enums\OrderStatus;
use App\Exceptions\ConflictException;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class OrderLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancelling_an_unpaid_order_releases_reserved_inventory(): void
    {
        [$order, $inventory] = $this->createOrder();

        $cancelled = app(CancelOrder::class)->handle($order);

        self::assertSame(OrderStatus::Cancelled, $cancelled->status);
        self::assertSame(0, $inventory->refresh()->reserved_quantity);
        $this->assertDatabaseHas('inventory_reservations', [
            'order_id' => $order->getKey(),
            'status' => ReservationStatus::Released->value,
        ]);
        $this->assertDatabaseHas('outbox_messages', [
            'event_type' => 'order.cancelled',
            'aggregate_id' => $order->public_id,
        ]);
    }

    public function test_payment_initiation_is_idempotent_and_blocks_cancellation(): void
    {
        [$order] = $this->createOrder();

        $first = app(InitiatePayment::class)->handle($order);
        $second = app(InitiatePayment::class)->handle($order);

        self::assertSame($first->getKey(), $second->getKey());
        self::assertSame($first->provider_reference, $second->provider_reference);
        $this->assertDatabaseCount('payments', 1);

        $this->expectException(ConflictException::class);
        app(CancelOrder::class)->handle($order);
    }

    public function test_expired_unpaid_reservations_are_released(): void
    {
        [$order, $inventory] = $this->createOrder();

        $this->travel(16)->minutes();
        $this->artisan('orders:expire-reservations')->assertSuccessful();

        self::assertSame(OrderStatus::Expired, $order->refresh()->status);
        self::assertSame(0, $inventory->refresh()->reserved_quantity);
        $this->assertDatabaseHas('inventory_reservations', [
            'order_id' => $order->getKey(),
            'status' => ReservationStatus::Expired->value,
        ]);
    }

    public function test_an_order_with_a_payment_is_not_expired_by_the_reservation_command(): void
    {
        [$order, $inventory] = $this->createOrder();
        app(InitiatePayment::class)->handle($order);

        $this->travel(16)->minutes();
        $this->artisan('orders:expire-reservations')->assertSuccessful();

        self::assertSame(OrderStatus::PendingPayment, $order->refresh()->status);
        self::assertSame(2, $inventory->refresh()->reserved_quantity);
    }

    /** @return array{0: \App\Models\Order, 1: InventoryItem} */
    private function createOrder(): array
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'price_minor' => 2500,
            'currency' => 'USD',
        ]);
        $inventory = InventoryItem::query()->create([
            'product_id' => $product->getKey(),
            'available_quantity' => 10,
            'reserved_quantity' => 0,
            'version' => 0,
        ]);

        $result = app(CreateOrder::class)->handle($user, [
            ['product_id' => (int) $product->getKey(), 'quantity' => 2],
        ], 'lifecycle-'.strtolower((string) \Illuminate\Support\Str::ulid()));

        return [$result['order'], $inventory];
    }
}
