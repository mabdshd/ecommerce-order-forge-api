<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Payments\Enums\PaymentStatus;
use App\Exceptions\InvalidStateTransitionException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Payment extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'public_id', 'order_id', 'provider', 'provider_reference', 'status',
        'amount_minor', 'currency', 'failure_code', 'failure_message',
    ];

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'amount_minor' => 'integer',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function markProcessing(): void
    {
        $this->transitionTo(PaymentStatus::Processing, [PaymentStatus::Created]);
    }

    public function markSucceeded(): void
    {
        $this->transitionTo(PaymentStatus::Succeeded, [PaymentStatus::Created, PaymentStatus::Processing]);
        $this->failure_code = null;
        $this->failure_message = null;
    }

    public function markFailed(?string $code, ?string $message): void
    {
        $this->transitionTo(PaymentStatus::Failed, [PaymentStatus::Created, PaymentStatus::Processing]);
        $this->failure_code = $code;
        $this->failure_message = $message;
    }

    /** @param list<PaymentStatus> $allowedFrom */
    private function transitionTo(PaymentStatus $target, array $allowedFrom): void
    {
        $current = $this->status;

        if (! $current instanceof PaymentStatus || ! in_array($current, $allowedFrom, true)) {
            throw new InvalidStateTransitionException(
                'Payment',
                $current instanceof PaymentStatus ? $current->value : 'unknown',
                $target->value,
            );
        }

        $this->status = $target;
    }
}
