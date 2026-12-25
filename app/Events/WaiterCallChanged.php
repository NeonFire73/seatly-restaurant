<?php

namespace App\Events;

use App\Models\DiningTable;
use App\Support\Live;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/**
 * Гість покликав офіціанта або офіціант позначив виклик виконаним.
 */
class WaiterCallChanged implements ShouldBroadcastNow
{
    public function __construct(public readonly int $tableId) {}

    /**
     * @return list<Channel>
     */
    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel(Live::STAFF_HALL)];
        $table = DiningTable::find($this->tableId);

        if ($table !== null) {
            $channels[] = new Channel(Live::tableChannel($table));
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'call.changed';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [];
    }
}
