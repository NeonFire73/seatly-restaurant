<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/**
 * Працівникові надійшло сповіщення в панелі. Назва події й канал — ті, які слухає дзвіночок Filament;
 * власна подія Filament іде через чергу, а ця — одразу, як і решта сигналів.
 */
class StaffNotified implements ShouldBroadcastNow
{
    public function __construct(public readonly int $userId) {}

    /**
     * @return list<Channel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('App.Models.User.'.$this->userId)];
    }

    public function broadcastAs(): string
    {
        return 'database-notifications.sent';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [];
    }
}
