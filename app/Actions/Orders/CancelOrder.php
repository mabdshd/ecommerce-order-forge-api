<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Domain\Inventory\Enums\ReservationStatus;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\OutboxMessage;
use Illuminate\Support\Facades\DB;

final class CancelOrder
{
    public function handle(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            /** @var Order $locked */
            $locked = Order::query()->lockForUpdate()->findOrFail($order->getKey());
            $locked->load(['reservations', 'payment']);

            if ($locked->payment !== null) {
                throw new \App\Exceptions\ConflictException(
                    'PAYMENT_ALREADY_INITIATED',
                    'An order cannot be cancelled after payment processing has started.',
                );
            }

            $locked->cancel();
            $locked->save();

            foreach ($locked->reservations->sortBy('product_id') as $reservation) {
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

            OutboxMessage::record('order.cancelled', 'order', $locked->public_id, [
                'order_id' => $locked->public_id,
            ]);

            return $locked->load(['lines', 'payment']);
        }, attempts: 3);
    }
}
