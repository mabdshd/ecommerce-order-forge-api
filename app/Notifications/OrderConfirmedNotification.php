<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class OrderConfirmedNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly Order $order) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Order confirmed: '.$this->order->public_id)
            ->greeting('Your order is confirmed')
            ->line(sprintf(
                'Order %s has been confirmed for %s %.2f.',
                $this->order->public_id,
                $this->order->currency,
                $this->order->total_minor / 100,
            ))
            ->line('This message was dispatched through the OrderForge transactional outbox workflow.');
    }
}
