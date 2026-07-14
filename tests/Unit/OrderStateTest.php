<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Orders\Enums\OrderStatus;
use App\Exceptions\InvalidStateTransitionException;
use App\Models\Order;
use PHPUnit\Framework\TestCase;

final class OrderStateTest extends TestCase
{
    public function test_a_pending_order_can_be_confirmed(): void
    {
        $order = new Order(['status' => OrderStatus::PendingPayment]);
        $order->confirm();

        self::assertSame(OrderStatus::Confirmed, $order->status);
    }

    public function test_a_draft_order_cannot_be_confirmed_directly(): void
    {
        $order = new Order(['status' => OrderStatus::Draft]);

        $this->expectException(InvalidStateTransitionException::class);
        $order->confirm();
    }
}
