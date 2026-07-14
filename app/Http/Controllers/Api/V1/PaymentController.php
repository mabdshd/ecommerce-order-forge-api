<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Payments\InitiatePayment;
use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Order;
use Illuminate\Support\Facades\Gate;

final class PaymentController extends Controller
{
    public function store(Order $order, InitiatePayment $action): PaymentResource
    {
        Gate::authorize('update', $order);

        return new PaymentResource($action->handle($order));
    }
}
