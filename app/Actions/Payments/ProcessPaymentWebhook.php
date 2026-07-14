<?php

declare(strict_types=1);

namespace App\Actions\Payments;

use App\Domain\Inventory\Enums\ReservationStatus;
use App\Domain\Payments\Enums\PaymentStatus;
use App\Exceptions\ApiException;
use App\Exceptions\ConflictException;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\OutboxMessage;
use App\Models\Payment;
use App\Models\WebhookReceipt;
use App\Support\Webhooks\PaymentWebhookSigner;
use Illuminate\Support\Facades\DB;
use JsonException;

final class ProcessPaymentWebhook
{
    public function __construct(private readonly PaymentWebhookSigner $signer) {}

    /** @return array{duplicate: bool, payment: Payment|null} */
    public function handle(string $rawPayload, ?string $signature): array
    {
        $this->signer->verify($rawPayload, $signature);

        try {
            $payload = json_decode($rawPayload, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new ApiException('INVALID_WEBHOOK_PAYLOAD', 'The payment webhook body is not valid JSON.', 400);
        }

        if (! is_array($payload)) {
            throw new ApiException('INVALID_WEBHOOK_PAYLOAD', 'The payment webhook payload must be an object.', 400);
        }

        $eventId = $payload['id'] ?? null;
        $eventType = $payload['type'] ?? null;
        $data = $payload['data'] ?? null;
        $reference = is_array($data) ? ($data['payment_reference'] ?? null) : null;

        if (! is_string($eventId) || ! is_string($eventType) || ! is_array($data) || ! is_string($reference)) {
            throw new ApiException('INVALID_WEBHOOK_PAYLOAD', 'The payment webhook is missing required fields.', 400);
        }

        if (! in_array($eventType, ['payment.succeeded', 'payment.failed'], true)) {
            throw new ApiException('UNSUPPORTED_WEBHOOK_EVENT', 'The payment webhook event type is unsupported.', 422);
        }

        $provider = (string) config('services.payment.provider', 'fake');
        $payloadHash = hash('sha256', $rawPayload);

        return DB::transaction(function () use (
            $eventId,
            $eventType,
            $reference,
            $data,
            $provider,
            $payloadHash,
        ): array {
            $inserted = DB::table('webhook_receipts')->insertOrIgnore([
                'provider' => $provider,
                'provider_event_id' => $eventId,
                'event_type' => $eventType,
                'payload_hash' => $payloadHash,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($inserted === 0) {
                /** @var WebhookReceipt $existingReceipt */
                $existingReceipt = WebhookReceipt::query()
                    ->where('provider', $provider)
                    ->where('provider_event_id', $eventId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! hash_equals($existingReceipt->payload_hash, $payloadHash)) {
                    throw new ConflictException(
                        'WEBHOOK_EVENT_REUSED',
                        'The provider event identifier was reused with a different payload.',
                    );
                }

                return ['duplicate' => true, 'payment' => null];
            }

            /** @var WebhookReceipt $receipt */
            $receipt = WebhookReceipt::query()
                ->where('provider', $provider)
                ->where('provider_event_id', $eventId)
                ->lockForUpdate()
                ->firstOrFail();

            // First find the owning order without a lock, then acquire locks in
            // the same order used by user-facing actions: order, payment, stock.
            /** @var Payment|null $paymentLookup */
            $paymentLookup = Payment::query()->where('provider_reference', $reference)->first();

            if ($paymentLookup === null) {
                throw new ApiException('PAYMENT_NOT_FOUND', 'No payment matches the webhook reference.', 404);
            }

            /** @var Order $order */
            $order = Order::query()
                ->with('reservations')
                ->lockForUpdate()
                ->findOrFail($paymentLookup->order_id);

            /** @var Payment $payment */
            $payment = Payment::query()->lockForUpdate()->findOrFail($paymentLookup->getKey());

            if (! hash_equals((string) $payment->provider_reference, $reference)) {
                throw new ConflictException(
                    'PAYMENT_REFERENCE_CHANGED',
                    'The payment reference changed while the webhook was being processed.',
                );
            }

            if ($eventType === 'payment.succeeded' && $payment->status === PaymentStatus::Succeeded) {
                $receipt->processed_at = now();
                $receipt->save();

                return ['duplicate' => true, 'payment' => $payment];
            }

            if ($eventType === 'payment.failed' && $payment->status === PaymentStatus::Failed) {
                $receipt->processed_at = now();
                $receipt->save();

                return ['duplicate' => true, 'payment' => $payment];
            }

            if ($eventType === 'payment.succeeded') {
                if ($payment->status === PaymentStatus::Failed) {
                    throw new ConflictException('PAYMENT_ALREADY_FAILED', 'A failed payment cannot later be marked successful.');
                }

                $payment->markSucceeded();
                $order->confirm();

                foreach ($order->reservations->sortBy('product_id') as $reservation) {
                    if ($reservation->status !== ReservationStatus::Active) {
                        continue;
                    }

                    /** @var InventoryItem $stock */
                    $stock = InventoryItem::query()
                        ->where('product_id', $reservation->product_id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $stock->available_quantity = max(0, $stock->available_quantity - $reservation->quantity);
                    $stock->reserved_quantity = max(0, $stock->reserved_quantity - $reservation->quantity);
                    $stock->version += 1;
                    $stock->save();

                    $reservation->status = ReservationStatus::Committed;
                    $reservation->save();
                }

                OutboxMessage::record('order.confirmed', 'order', $order->public_id, [
                    'order_id' => $order->public_id,
                    'user_id' => $order->user_id,
                    'payment_id' => $payment->public_id,
                ]);
            } else {
                $failureCode = is_string($data['failure_code'] ?? null)
                    ? $data['failure_code']
                    : 'payment_declined';
                $failureMessage = is_string($data['failure_message'] ?? null)
                    ? $data['failure_message']
                    : 'The payment provider declined the payment.';

                $payment->markFailed($failureCode, $failureMessage);
                $order->markPaymentFailed();

                foreach ($order->reservations->sortBy('product_id') as $reservation) {
                    if ($reservation->status !== ReservationStatus::Active) {
                        continue;
                    }

                    /** @var InventoryItem $stock */
                    $stock = InventoryItem::query()
                        ->where('product_id', $reservation->product_id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $stock->reserved_quantity = max(0, $stock->reserved_quantity - $reservation->quantity);
                    $stock->version += 1;
                    $stock->save();

                    $reservation->status = ReservationStatus::Released;
                    $reservation->save();
                }

                OutboxMessage::record('payment.failed', 'payment', $payment->public_id, [
                    'order_id' => $order->public_id,
                    'payment_id' => $payment->public_id,
                    'failure_code' => $failureCode,
                ]);
            }

            $payment->save();
            $order->save();
            $receipt->processed_at = now();
            $receipt->save();

            return ['duplicate' => false, 'payment' => $payment->refresh()];
        }, attempts: 3);
    }
}
