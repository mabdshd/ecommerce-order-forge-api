<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Order;
use App\Notifications\OrderConfirmedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class SendOrderConfirmation implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60, 300];

    public function __construct(public readonly string $orderPublicId) {}

    public function uniqueId(): string
    {
        return $this->orderPublicId;
    }

    public function handle(): void
    {
        /** @var Order $order */
        $order = Order::query()->with('user')->where('public_id', $this->orderPublicId)->firstOrFail();
        $order->user->notify(new OrderConfirmedNotification($order));
    }
}
