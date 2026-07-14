<?php

declare(strict_types=1);

namespace App\Support\Idempotency;

final class RequestFingerprint
{
    /** @param array<array-key, mixed> $payload */
    public static function from(array $payload): string
    {
        $normalized = self::normalize($payload);

        return hash('sha256', json_encode($normalized, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    private static function normalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            $normalized = array_map(self::normalize(...), $value);
            usort($normalized, static fn (mixed $left, mixed $right): int => strcmp(
                json_encode($left, JSON_THROW_ON_ERROR),
                json_encode($right, JSON_THROW_ON_ERROR),
            ));

            return $normalized;
        }

        ksort($value);

        foreach ($value as $key => $item) {
            $value[$key] = self::normalize($item);
        }

        return $value;
    }
}
