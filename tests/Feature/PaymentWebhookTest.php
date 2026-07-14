<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Orders\CreateOrder;
use App\Actions\Payments\InitiatePayment;
use App\Domain\Inventory\Enums\ReservationStatus;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Payments\Enums\PaymentStatus;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\User;
use App\Support\Webhooks\PaymentWebhookSigner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_signed_success_webhook_confirms_the_order_exactly_once(): void
    {
        [$order, $payment, $inventory] = $this->createPayableOrder();
        $signer = app(PaymentWebhookSigner::class);

        $payload = json_encode([
            'id' => 'evt_success_001',
            'type' => 'payment.succeeded',
            'data' => ['payment_reference' => $payment->provider_reference],
        ], JSON_THROW_ON_ERROR);

        $signature = $signer->sign($payload);

        $this->withHeader('X-OrderForge-Signature', $signature)
            ->call('POST', '/api/v1/webhooks/payments', [], [], [], ['CONTENT_TYPE' => 'application/json'], $payload)
            ->assertOk()
            ->assertJsonPath('data.duplicate', false);

        $order->refresh();
        $payment->refresh();
        $inventory->refresh();

        self::assertSame(OrderStatus::Confirmed, $order->status);
        self::assertSame(PaymentStatus::Succeeded, $payment->status);
        self::assertSame(8, $inventory->available_quantity);
        self::assertSame(0, $inventory->reserved_quantity);
        $this->assertDatabaseHas('inventory_reservations', ['status' => ReservationStatus::Committed->value]);

        $this->withHeader('X-OrderForge-Signature', $signature)
            ->call('POST', '/api/v1/webhooks/payments', [], [], [], ['CONTENT_TYPE' => 'application/json'], $payload)
            ->assertOk()
            ->assertJsonPath('data.duplicate', true);

        $inventory->refresh();
        self::assertSame(8, $inventory->available_quantity);
        $this->assertDatabaseCount('webhook_receipts', 1);
    }


    public function test_a_failed_webhook_releases_inventory_and_marks_the_order_failed(): void
    {
        [$order, $payment, $inventory] = $this->createPayableOrder();
        $signer = app(PaymentWebhookSigner::class);

        $payload = json_encode([
            'id' => 'evt_failure_001',
            'type' => 'payment.failed',
            'data' => [
                'payment_reference' => $payment->provider_reference,
                'failure_code' => 'card_declined',
                'failure_message' => 'The card was declined.',
            ],
        ], JSON_THROW_ON_ERROR);

        $this->withHeader('X-OrderForge-Signature', $signer->sign($payload))
            ->call('POST', '/api/v1/webhooks/payments', [], [], [], ['CONTENT_TYPE' => 'application/json'], $payload)
            ->assertOk()
            ->assertJsonPath('data.duplicate', false);

        self::assertSame(OrderStatus::PaymentFailed, $order->refresh()->status);
        self::assertSame(PaymentStatus::Failed, $payment->refresh()->status);
        self::assertSame(0, $inventory->refresh()->reserved_quantity);
        $this->assertDatabaseHas('inventory_reservations', ['status' => ReservationStatus::Released->value]);
    }

    public function test_a_provider_event_id_cannot_be_reused_with_a_different_payload(): void
    {
        [, $payment] = $this->createPayableOrder();
        $signer = app(PaymentWebhookSigner::class);

        $first = json_encode([
            'id' => 'evt_reused_001',
            'type' => 'payment.succeeded',
            'data' => ['payment_reference' => $payment->provider_reference],
        ], JSON_THROW_ON_ERROR);

        $this->withHeader('X-OrderForge-Signature', $signer->sign($first))
            ->call('POST', '/api/v1/webhooks/payments', [], [], [], ['CONTENT_TYPE' => 'application/json'], $first)
            ->assertOk();

        $changed = json_encode([
            'id' => 'evt_reused_001',
            'type' => 'payment.failed',
            'data' => ['payment_reference' => $payment->provider_reference],
        ], JSON_THROW_ON_ERROR);

        $this->withHeader('X-OrderForge-Signature', $signer->sign($changed))
            ->call('POST', '/api/v1/webhooks/payments', [], [], [], ['CONTENT_TYPE' => 'application/json'], $changed)
            ->assertConflict()
            ->assertJsonPath('error.code', 'WEBHOOK_EVENT_REUSED');
    }

    public function test_an_invalid_webhook_signature_is_rejected(): void
    {
        $payload = json_encode([
            'id' => 'evt_invalid_001',
            'type' => 'payment.succeeded',
            'data' => ['payment_reference' => 'fake_missing'],
        ], JSON_THROW_ON_ERROR);

        $this->withHeader('X-OrderForge-Signature', 't=1,v1=invalid')
            ->call('POST', '/api/v1/webhooks/payments', [], [], [], ['CONTENT_TYPE' => 'application/json'], $payload)
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'INVALID_WEBHOOK_SIGNATURE');
    }

    /** @return array{0: \App\Models\Order, 1: \App\Models\Payment, 2: InventoryItem} */
    private function createPayableOrder(): array
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price_minor' => 2500, 'currency' => 'USD']);
        $inventory = InventoryItem::query()->create([
            'product_id' => $product->getKey(),
            'available_quantity' => 10,
            'reserved_quantity' => 0,
            'version' => 0,
        ]);

        $result = app(CreateOrder::class)->handle($user, [
            ['product_id' => (int) $product->getKey(), 'quantity' => 2],
        ], 'webhook-test-001');

        $payment = app(InitiatePayment::class)->handle($result['order']);

        return [$result['order'], $payment, $inventory];
    }
}
