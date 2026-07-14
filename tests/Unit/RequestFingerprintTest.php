<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Idempotency\RequestFingerprint;
use PHPUnit\Framework\TestCase;

final class RequestFingerprintTest extends TestCase
{
    public function test_equivalent_payloads_have_the_same_fingerprint(): void
    {
        $left = ['items' => [
            ['product_id' => 2, 'quantity' => 1],
            ['quantity' => 2, 'product_id' => 1],
        ]];

        $right = ['items' => [
            ['product_id' => 1, 'quantity' => 2],
            ['product_id' => 2, 'quantity' => 1],
        ]];

        self::assertSame(RequestFingerprint::from($left), RequestFingerprint::from($right));
    }
}
