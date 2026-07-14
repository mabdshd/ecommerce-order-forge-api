<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Orders\CancelOrder;
use App\Actions\Orders\CreateOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

final class OrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        return OrderResource::collection(
            Order::query()
                ->with(['lines', 'payment'])
                ->where('user_id', $user->getKey())
                ->latest('id')
                ->paginate(20),
        );
    }

    public function store(StoreOrderRequest $request, CreateOrder $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var list<array{product_id: int, quantity: int}> $items */
        $items = $request->validated('items');

        $result = $action->handle($user, $items, $request->idempotencyKey());

        return (new OrderResource($result['order']))
            ->response()
            ->setStatusCode($result['replayed'] ? 200 : 201)
            ->header('Idempotency-Replayed', $result['replayed'] ? 'true' : 'false');
    }

    public function show(Request $request, Order $order): OrderResource
    {
        Gate::authorize('view', $order);

        return new OrderResource($order->load(['lines', 'payment']));
    }

    public function cancel(Request $request, Order $order, CancelOrder $action): OrderResource
    {
        Gate::authorize('update', $order);

        return new OrderResource($action->handle($order));
    }
}
