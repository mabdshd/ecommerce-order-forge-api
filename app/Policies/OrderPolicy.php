<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

final class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $user->is_admin || $order->user_id === $user->getKey();
    }

    public function update(User $user, Order $order): bool
    {
        return $this->view($user, $order);
    }
}
