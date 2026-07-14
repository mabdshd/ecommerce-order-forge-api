<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Payments\ProcessPaymentWebhook;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Support\Webhooks\PaymentWebhookSigner;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

final class PaymentSimulatorController extends Controller
{
    public function succeed(
        Payment $payment,
        PaymentWebhookSigner $signer,
        ProcessPaymentWebhook $processor,
    ): JsonResponse {
        return $this->deliver('payment.succeeded', $payment, $signer, $processor);
    }

    public function fail(
        Payment $payment,
        PaymentWebhookSigner $signer,
        ProcessPaymentWebhook $processor,
    ): JsonResponse {
        return $this->deliver('payment.failed', $payment, $signer, $processor);
    }

    private function deliver(
        string $type,
        Payment $payment,
        PaymentWebhookSigner $signer,
        ProcessPaymentWebhook $processor,
    ): JsonResponse {
        abort_unless(app()->environment(['local', 'testing']), 404);
        $payment->loadMissing('order');
        Gate::authorize('update', $payment->order);

        $payload = [
            'id' => 'evt_'.Str::lower((string) Str::ulid()),
            'type' => $type,
            'created_at' => now()->toISOString(),
            'data' => [
                'payment_reference' => $payment->provider_reference,
                'failure_code' => $type === 'payment.failed' ? 'card_declined' : null,
                'failure_message' => $type === 'payment.failed' ? 'The simulated payment was declined.' : null,
            ],
        ];

        $raw = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $result = $processor->handle($raw, $signer->sign($raw));

        return response()->json([
            'data' => [
                'event' => $payload,
                'duplicate' => $result['duplicate'],
                'payment_id' => $result['payment']?->public_id,
            ],
        ]);
    }
}
