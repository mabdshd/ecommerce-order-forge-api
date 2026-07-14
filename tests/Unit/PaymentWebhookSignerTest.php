<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Exceptions\InvalidWebhookSignatureException;
use App\Support\Webhooks\PaymentWebhookSigner;
use Tests\TestCase;

final class PaymentWebhookSignerTest extends TestCase
{
    public function test_it_verifies_an_authentic_payload(): void
    {
        config()->set('services.payment.webhook_secret', 'unit-test-secret');
        config()->set('services.payment.webhook_tolerance', 300);

        $signer = new PaymentWebhookSigner();
        $payload = '{"id":"evt_1"}';

        $signer->verify($payload, $signer->sign($payload));

        $this->addToAssertionCount(1);
    }

    public function test_it_rejects_a_modified_payload(): void
    {
        config()->set('services.payment.webhook_secret', 'unit-test-secret');

        $signer = new PaymentWebhookSigner();
        $signature = $signer->sign('{"id":"evt_1"}');

        $this->expectException(InvalidWebhookSignatureException::class);
        $signer->verify('{"id":"evt_2"}', $signature);
    }
}
