<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Orders\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_cannot_read_another_customers_order(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $order = Order::query()->create([
            'public_id' => '01HZZZZZZZZZZZZZZZZZZZZZZZ',
            'user_id' => $owner->getKey(),
            'status' => OrderStatus::PendingPayment,
            'subtotal_minor' => 1000,
            'total_minor' => 1000,
            'currency' => 'USD',
        ]);

        Sanctum::actingAs($other, ['orders:read']);

        $this->getJson('/api/v1/orders/'.$order->public_id)->assertForbidden();
    }

    public function test_a_token_without_the_required_ability_is_rejected(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, []);

        $this->getJson('/api/v1/orders')
            ->assertForbidden()
            ->assertJsonPath('error.code', 'TOKEN_ABILITY_REQUIRED');
    }
}
