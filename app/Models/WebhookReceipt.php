<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class WebhookReceipt extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'provider', 'provider_event_id', 'event_type', 'payload_hash', 'processed_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['processed_at' => 'datetime'];
    }
}
