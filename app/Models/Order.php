<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Orders\Enums\OrderStatus;
use App\Exceptions\InvalidStateTransitionException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class Order extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'public_id', 'user_id', 'status', 'subtotal_minor', 'total_minor', 'currency',
    ];

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal_minor' => 'integer',
            'total_minor' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<OrderLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class);
    }

    /** @return HasMany<InventoryReservation, $this> */
    public function reservations(): HasMany
    {
        return $this->hasMany(InventoryReservation::class);
    }

    /** @return HasOne<Payment, $this> */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function markPendingPayment(): void
    {
        $this->transitionTo(OrderStatus::PendingPayment, [OrderStatus::Draft]);
    }

    public function confirm(): void
    {
        $this->transitionTo(OrderStatus::Confirmed, [OrderStatus::PendingPayment]);
    }

    public function markPaymentFailed(): void
    {
        $this->transitionTo(OrderStatus::PaymentFailed, [OrderStatus::PendingPayment]);
    }

    public function cancel(): void
    {
        $this->transitionTo(OrderStatus::Cancelled, [OrderStatus::Draft, OrderStatus::PendingPayment]);
    }

    public function expire(): void
    {
        $this->transitionTo(OrderStatus::Expired, [OrderStatus::PendingPayment]);
    }

    /** @param list<OrderStatus> $allowedFrom */
    private function transitionTo(OrderStatus $target, array $allowedFrom): void
    {
        $current = $this->status;

        if (! $current instanceof OrderStatus || ! in_array($current, $allowedFrom, true)) {
            throw new InvalidStateTransitionException(
                'Order',
                $current instanceof OrderStatus ? $current->value : 'unknown',
                $target->value,
            );
        }

        $this->status = $target;
    }
}
