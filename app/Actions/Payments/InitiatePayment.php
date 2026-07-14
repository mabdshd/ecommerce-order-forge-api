<?php

declare(strict_types=1);

namespace App\Actions\Payments;

use App\Contracts\Payments\PaymentGateway;
use App\Domain\Inventory\Enums\ReservationStatus;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Payments\Enums\PaymentStatus;
use App\Exceptions\ConflictException;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class InitiatePayment
{
    public function __construct(private readonly PaymentGateway $gateway) {}

    public function handle(Order $order): Payment
    {
        $payment = DB::transaction(function () use ($order): Payment {
            /** @var Order $locked */
            $locked = Order::query()->with('reservations')->lockForUpdate()->findOrFail($order->getKey());

            if ($locked->status !== OrderStatus::PendingPayment) {
                throw new ConflictException('ORDER_NOT_PAYABLE', 'Only pending-payment orders can start a payment.');
            }

            $hasExpiredReservation = $locked->reservations->contains(
                fn ($reservation): bool => $reservation->status !== ReservationStatus::Active
                    || $reservation->expires_at->isPast(),
            );

            if ($hasExpiredReservation) {
                throw new ConflictException('RESERVATION_EXPIRED', 'The inventory reservation has expired. Create a new order.');
            }

            /** @var Payment|null $existing */
            $existing = Payment::query()->where('order_id', $locked->getKey())->first();
            if ($existing !== null) {
                return $existing;
            }

            try {
                return Payment::query()->create([
                    'public_id' => (string) Str::ulid(),
                    'order_id' => $locked->getKey(),
                    'provider' => (string) config('services.payment.provider', 'fake'),
                    'status' => PaymentStatus::Created,
                    'amount_minor' => $locked->total_minor,
                    'currency' => $locked->currency,
                ]);
            } catch (QueryException $exception) {
                // The unique order_id constraint is the final guard when two
                // payment initiation requests race after the order lock is released.
                /** @var Payment|null $racedPayment */
                $racedPayment = Payment::query()->where('order_id', $locked->getKey())->first();

                if ($racedPayment !== null) {
                    return $racedPayment;
                }

                throw $exception;
            }
        }, attempts: 3);

        if ($payment->provider_reference !== null) {
            return $payment;
        }

        // External provider calls intentionally happen outside the database
        // transaction. Providers must use the payment public ID as their
        // idempotency key so this operation can be safely retried.
        $providerReference = $this->gateway->createPayment($payment);

        return DB::transaction(function () use ($payment, $providerReference): Payment {
            /** @var Payment $locked */
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->getKey());

            if ($locked->provider_reference !== null) {
                return $locked;
            }

            $locked->provider_reference = $providerReference;
            $locked->markProcessing();
            $locked->save();

            return $locked->refresh();
        }, attempts: 3);
    }
}
