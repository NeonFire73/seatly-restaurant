<?php

namespace App\Actions\Tables;

use App\Enums\WaiterCallStatus;
use App\Events\WaiterCallChanged;
use App\Models\DiningTable;
use App\Models\User;
use App\Support\Live;

/**
 * Офіціант підійшов до столика: усі його нові виклики позначаються виконаними (частина 2, п. 7.2).
 */
class ResolveWaiterCalls
{
    public function handle(DiningTable $table, User $by): int
    {
        $resolved = $table->waiterCalls()
            ->where('status', WaiterCallStatus::New)
            ->update([
                'status' => WaiterCallStatus::Done,
                'handled_by' => $by->id,
                'handled_at' => now(),
            ]);

        // Масове оновлення не викликає подій моделі, тож сигнал екранам надсилається тут
        Live::announce(new WaiterCallChanged($table->id), 'call:'.$table->id);

        return $resolved;
    }
}
