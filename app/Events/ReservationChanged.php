<?php

namespace App\Events;

use App\Models\Reservation;
use App\Support\Live;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/**
 * Бронювання створено, перенесено або змінило статус.
 */
class ReservationChanged implements ShouldBroadcastNow
{
    public function __construct(public readonly int $reservationId) {}

    /**
     * @return list<Channel>
     */
    public function broadcastOn(): array
    {
        // Кухні бронювання потрібне через попередні замовлення «до часу»: перенесення зсуває початок готування
        $channels = [new PrivateChannel(Live::STAFF_HALL), new PrivateChannel(Live::STAFF_KITCHEN)];
        $reservation = Reservation::find($this->reservationId);

        if ($reservation !== null) {
            $channels[] = new Channel(Live::reservationChannel($reservation));
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'reservation.changed';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [];
    }
}
