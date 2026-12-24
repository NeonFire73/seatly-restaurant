<?php

use App\Models\User;
use App\Support\Live;
use Illuminate\Support\Facades\Broadcast;

/*
 * Приватні канали персоналу (частина 2, п. 7.11). Гостьові сторінки слухають відкриті канали,
 * назва яких виводиться з токена сторінки (App\Support\Live), тому тут їх немає.
 */

Broadcast::channel(Live::STAFF_HALL, fn (User $user) => in_array(Live::STAFF_HALL, Live::staffChannelsFor($user), true));

Broadcast::channel(Live::STAFF_KITCHEN, fn (User $user) => in_array(Live::STAFF_KITCHEN, Live::staffChannelsFor($user), true));

Broadcast::channel(Live::STAFF_PAYMENTS, fn (User $user) => in_array(Live::STAFF_PAYMENTS, Live::staffChannelsFor($user), true));

// Канал дзвіночка Filament: сповіщення працівника бачить лише він сам
Broadcast::channel('App.Models.User.{id}', fn (User $user, int $id) => $user->is_active && $user->id === $id);
