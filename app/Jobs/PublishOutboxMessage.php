<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\OutboxMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

final class PublishOutboxMessage implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public int $timeout = 30;

    public int $uniqueFor = 300;

    /** @var list<int> */
    public array $backoff = [5, 15, 60, 180];

    public function __construct(public readonly int $messageId)
    {
        $this->onQueue('outbox');
    }

    public function uniqueId(): string
    {
        return (string) $this->messageId;
    }

    public function handle(): void
    {
        /** @var OutboxMessage|null $message */
        $message = OutboxMessage::query()->find($this->messageId);

        if ($message === null || $message->published_at !== null) {
            return;
        }

        try {
            if ($message->event_type === 'order.confirmed') {
                $orderId = $message->payload['order_id'] ?? null;
                if (is_string($orderId)) {
                    SendOrderConfirmation::dispatch($orderId)->onQueue('notifications');
                }
            }

            Log::info('Outbox event published.', [
                'event_id' => $message->event_id,
                'event_type' => $message->event_type,
                'aggregate_type' => $message->aggregate_type,
                'aggregate_id' => $message->aggregate_id,
            ]);

            $message->published_at = now();
            $message->attempts += 1;
            $message->last_error = null;
            $message->save();
        } catch (Throwable $exception) {
            $message->attempts += 1;
            $message->last_error = mb_substr($exception->getMessage(), 0, 1000);
            $message->save();

            throw $exception;
        }
    }
}
