<?php

declare(strict_types=1);

namespace App\Support\Webhooks;

use App\Exceptions\InvalidWebhookSignatureException;

final class PaymentWebhookSigner
{
    public function sign(string $payload, ?int $timestamp = null): string
    {
        $timestamp ??= time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, $this->secret());

        return sprintf('t=%d,v1=%s', $timestamp, $signature);
    }

    public function verify(string $payload, ?string $header): void
    {
        if ($header === null || $header === '') {
            throw new InvalidWebhookSignatureException('The payment webhook signature header is missing.');
        }

        $parts = [];
        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, null);
            if ($key !== null && $value !== null) {
                $parts[$key] = $value;
            }
        }

        $timestamp = filter_var($parts['t'] ?? null, FILTER_VALIDATE_INT);
        $provided = $parts['v1'] ?? null;

        if (! is_int($timestamp) || ! is_string($provided)) {
            throw new InvalidWebhookSignatureException();
        }

        $tolerance = (int) config('services.payment.webhook_tolerance', 300);
        if (abs(time() - $timestamp) > $tolerance) {
            throw new InvalidWebhookSignatureException('The payment webhook timestamp is outside the accepted tolerance.');
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, $this->secret());
        if (! hash_equals($expected, $provided)) {
            throw new InvalidWebhookSignatureException();
        }
    }

    private function secret(): string
    {
        $secret = (string) config('services.payment.webhook_secret');
        if ($secret === '') {
            throw new InvalidWebhookSignatureException('The payment webhook secret is not configured.');
        }

        return $secret;
    }
}
