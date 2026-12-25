<?php

namespace App\Events;

use App\Models\Payment;
use App\Support\Live;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/**
 * Платіж створено або він змінив статус: сплачено, відхилено, повернено.
 */
class PaymentChanged implements ShouldBroadcastNow
{
    public function __construct(public readonly string $paymentId) {}

    /**
     * @return list<Channel>
     */
    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel(Live::STAFF_PAYMENTS)];
        $payment = Payment::with(['order.table', 'reservation'])->find($this->paymentId);

        if ($payment === null) {
            return $channels;
        }

        $channels[] = new Channel(Live::paymentChannel($payment));

        if ($payment->order?->table !== null) {
            $channels[] = new Channel(Live::tableChannel($payment->order->table));
        }

        if ($payment->reservation !== null) {
            $channels[] = new Channel(Live::reservationChannel($payment->reservation));
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'payment.changed';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [];
    }
}
