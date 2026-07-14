<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\PublishOutboxMessage;
use App\Models\OutboxMessage;
use Illuminate\Console\Command;

final class PublishOutboxMessages extends Command
{
    protected $signature = 'outbox:publish {--limit=}';

    protected $description = 'Dispatch unpublished transactional outbox messages.';

    public function handle(): int
    {
        $limit = max(1, (int) ($this->option('limit') ?: config('services.orderforge.outbox_batch_size', 100)));

        $ids = OutboxMessage::query()
            ->whereNull('published_at')
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id');

        foreach ($ids as $id) {
            PublishOutboxMessage::dispatch((int) $id);
        }

        $this->info(sprintf('Dispatched %d outbox message(s).', $ids->count()));

        return self::SUCCESS;
    }
}
