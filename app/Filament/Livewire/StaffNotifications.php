<?php

namespace App\Filament\Livewire;

use Filament\Livewire\DatabaseNotifications;
use Livewire\Attributes\On;

/**
 * Дзвіночок панелі. Нові сповіщення приходять сигналом Reverb, який слухає сам компонент Filament;
 * цей клас додає лише запасне опитування на час, коли з'єднання немає (частина 2, п. 7.11).
 */
class StaffNotifications extends DatabaseNotifications
{
    #[On('live-slow')]
    public function refreshLive(): void {}
}
