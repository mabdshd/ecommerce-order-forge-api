<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Domain\Inventory\Enums\ReservationStatus;
use App\Domain\Orders\Enums\OrderStatus;
use App\Exceptions\ConflictException;
use App\Exceptions\InsufficientInventoryException;
use App\Models\IdempotencyRecord;
use App\Models\InventoryItem;
use App\Models\InventoryReservation;
use App\Models\Order;
use App\Models\OutboxMessage;
use App\Models\Product;
use App\Models\User;
use App\Support\Idempotency\RequestFingerprint;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CreateOrder
{
    /**
     * @param list<array{product_id: int, quantity: int}> $items
     * @return array{order: Order, replayed: bool}
     */
    public function handle(User $user, array $items, string $idempotencyKey): array
    {
        usort($items, static fn (array $left, array $right): int => $left['product_id'] <=> $right['product_id']);
        $fingerprint = RequestFingerprint::from(['items' => $items]);
        $lockName = sprintf('order-idempotency:%d:%s', $user->getKey(), hash('sha256', $idempotencyKey));

        try {
            /** @var array{order: Order, replayed: bool} $result */
            $result = Cache::lock($lockName, 15)->block(5, function () use ($user, $items, $idempotencyKey, $fingerprint): array {
                $existing = IdempotencyRecord::query()
                    ->where('user_id', $user->getKey())
                    ->where('key', $idempotencyKey)
                    ->first();

                if ($existing !== null) {
                    if (! hash_equals($existing->request_fingerprint, $fingerprint)) {
                        throw new ConflictException(
                            'IDEMPOTENCY_KEY_REUSED',
                            'The idempotency key has already been used with a different request payload.',
                        );
                    }

                    if ($existing->order_id !== null) {
                        $order = Order::query()->with(['lines', 'payment'])->findOrFail($existing->order_id);

                        return ['order' => $order, 'replayed' => true];
                    }
                }

                return DB::transaction(function () use ($user, $items, $idempotencyKey, $fingerprint): array {
                    $record = IdempotencyRecord::query()->create([
                        'user_id' => $user->getKey(),
                        'key' => $idempotencyKey,
                        'request_fingerprint' => $fingerprint,
                        'expires_at' => now()->addSeconds((int) config('services.orderforge.idempotency_ttl', 86400)),
                    ]);

                    $productIds = array_values(array_unique(array_column($items, 'product_id')));
                    sort($productIds);
                    $products = Product::query()
                        ->whereIn('id', $productIds)
                        ->where('is_active', true)
                        ->get()
                        ->keyBy('id');

                    if ($products->count() !== count($productIds)) {
                        throw new ConflictException('PRODUCT_UNAVAILABLE', 'One or more requested products are unavailable.');
                    }

                    $inventory = InventoryItem::query()
                        ->whereIn('product_id', $productIds)
                        ->orderBy('product_id')
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('product_id');

                    $currency = null;
                    $subtotal = 0;

                    foreach ($items as $item) {
                        /** @var Product $product */
                        $product = $products->get($item['product_id']);
                        /** @var InventoryItem|null $stock */
                        $stock = $inventory->get($item['product_id']);

                        if ($stock === null) {
                            throw new ConflictException('INVENTORY_NOT_CONFIGURED', 'Inventory is not configured for a requested product.');
                        }

                        if ($stock->sellableQuantity() < $item['quantity']) {
                            throw new InsufficientInventoryException(
                                (int) $product->getKey(),
                                $item['quantity'],
                                $stock->sellableQuantity(),
                            );
                        }

                        $currency ??= $product->currency;
                        if ($currency !== $product->currency) {
                            throw new ConflictException('MIXED_CURRENCY_ORDER', 'All order lines must use the same currency.');
                        }

                        $subtotal += $product->price_minor * $item['quantity'];
                    }

                    $order = Order::query()->create([
                        'public_id' => (string) Str::ulid(),
                        'user_id' => $user->getKey(),
                        'status' => OrderStatus::Draft,
                        'subtotal_minor' => $subtotal,
                        'total_minor' => $subtotal,
                        'currency' => $currency ?? 'USD',
                    ]);

                    foreach ($items as $item) {
                        /** @var Product $product */
                        $product = $products->get($item['product_id']);
                        /** @var InventoryItem $stock */
                        $stock = $inventory->get($item['product_id']);

                        $order->lines()->create([
                            'product_id' => $product->getKey(),
                            'sku' => $product->sku,
                            'name' => $product->name,
                            'unit_price_minor' => $product->price_minor,
                            'quantity' => $item['quantity'],
                            'line_total_minor' => $product->price_minor * $item['quantity'],
                        ]);

                        InventoryReservation::query()->create([
                            'order_id' => $order->getKey(),
                            'product_id' => $product->getKey(),
                            'quantity' => $item['quantity'],
                            'status' => ReservationStatus::Active,
                            'expires_at' => now()->addMinutes(15),
                        ]);

                        $stock->reserved_quantity += $item['quantity'];
                        $stock->version += 1;
                        $stock->save();
                    }

                    $order->markPendingPayment();
                    $order->save();

                    OutboxMessage::record('order.created', 'order', $order->public_id, [
                        'order_id' => $order->public_id,
                        'user_id' => $user->getKey(),
                        'total_minor' => $order->total_minor,
                        'currency' => $order->currency,
                    ]);

                    $record->update([
                        'order_id' => $order->getKey(),
                        'response_status' => 201,
                        'response_body' => ['order_id' => $order->public_id],
                    ]);

                    return [
                        'order' => $order->load(['lines', 'payment']),
                        'replayed' => false,
                    ];
                }, attempts: 3);
            });

            return $result;
        } catch (LockTimeoutException) {
            throw new ConflictException(
                'IDEMPOTENCY_REQUEST_IN_PROGRESS',
                'A request using this idempotency key is already being processed. Retry shortly.',
            );
        }
    }
}
