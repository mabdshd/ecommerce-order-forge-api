<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Payments\ProcessPaymentWebhook;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, ProcessPaymentWebhook $action): JsonResponse
    {
        $result = $action->handle($request->getContent(), $request->header('X-OrderForge-Signature'));

        return response()->json([
            'data' => [
                'accepted' => true,
                'duplicate' => $result['duplicate'],
                'payment_id' => $result['payment']?->public_id,
            ],
        ]);
    }
}
