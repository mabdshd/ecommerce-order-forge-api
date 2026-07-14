<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Inventory\Enums\ReservationStatus;
use App\Domain\Orders\Enums\OrderStatus;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\OutboxMessage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class ExpireOrderReservations extends Command
{
    protected $signature = 'orders:expire-reservations {--limit=100}';

    protected $description = 'Expire pending orders whose inventory reservations have elapsed.';

    public function handle(): int
    {
        $ids = Order::query()
            ->where('status', OrderStatus::PendingPayment)
            ->whereDoesntHave('payment')
            ->whereHas('reservations', fn ($query) => $query
                ->where('status', ReservationStatus::Active)
                ->where('expires_at', '<=', now()))
            ->limit(max(1, (int) $this->option('limit')))
            ->pluck('id');

        foreach ($ids as $id) {
            DB::transaction(function () use ($id): void {
                /** @var Order|null $order */
                $order = Order::query()->with(['reservations', 'payment'])->lockForUpdate()->find($id);
                if (
                    $order === null
                    || $order->status !== OrderStatus::PendingPayment
                    || $order->payment !== null
                ) {
                    return;
                }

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

                    $reservation->status = ReservationStatus::Expired;
                    $reservation->save();
                }

                $order->expire();
                $order->save();

                OutboxMessage::record('order.expired', 'order', $order->public_id, [
                    'order_id' => $order->public_id,
                ]);
            }, attempts: 3);
        }

        $this->info(sprintf('Expired %d order(s).', $ids->count()));

        return self::SUCCESS;
    }
}
