<?php

namespace App\Events;

use App\Models\Order;
use App\Support\Live;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/**
 * Змінилося замовлення або його позиції: склад, статус позиції на кухні, сума, оплата.
 */
class OrderChanged implements ShouldBroadcastNow
{
    public function __construct(public readonly int $orderId) {}

    /**
     * @return list<Channel>
     */
    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel(Live::STAFF_HALL), new PrivateChannel(Live::STAFF_KITCHEN)];
        $order = Order::with(['table', 'reservation'])->find($this->orderId);

        if ($order?->table !== null) {
            $channels[] = new Channel(Live::tableChannel($order->table));
        }

        if ($order?->reservation !== null) {
            $channels[] = new Channel(Live::reservationChannel($order->reservation));
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'order.changed';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [];
    }
}
