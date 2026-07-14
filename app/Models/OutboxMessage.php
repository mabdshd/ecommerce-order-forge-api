<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class OutboxMessage extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'event_id', 'event_type', 'aggregate_type', 'aggregate_id', 'payload',
        'occurred_at', 'published_at', 'attempts', 'last_error',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'occurred_at' => 'datetime',
            'published_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    /** @param array<string, mixed> $payload */
    public static function record(string $eventType, string $aggregateType, string|int $aggregateId, array $payload): self
    {
        return self::query()->create([
            'event_id' => (string) Str::ulid(),
            'event_type' => $eventType,
            'aggregate_type' => $aggregateType,
            'aggregate_id' => (string) $aggregateId,
            'payload' => $payload,
            'occurred_at' => now(),
            'attempts' => 0,
        ]);
    }
}
