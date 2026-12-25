<?php

namespace App\Filament\Widgets;

use App\Enums\UserRole;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Reports\DashboardReport;
use App\Support\LocalTime;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Attributes\On;

/**
 * Що відбувається в залі просто зараз: бронювання на сьогодні й зайнятість. Бачать усі, хто працює із залом.
 * Власник і менеджер бачать ще й частку неявок (частина 2, п. 7.8).
 */
class ServiceStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    // Запити віджета легкі, тож він малюється разом зі сторінкою: відкладене завантаження
    // показувало порожні заглушки, доки п'ять віджетів по черзі ходили на сервер
    protected static bool $isLazy = false;

    // Оновлюється за сигналом мовлення, а без нього — запасним опитуванням зі скрипта live.js
    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasRole(UserRole::Owner, UserRole::Manager, UserRole::Waiter);
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $reservations = DashboardReport::todayReservations();
        $occupancy = DashboardReport::occupancy();
        /** @var Reservation|null $next */
        $next = $reservations->first(fn (Reservation $reservation) => $reservation->starts_at->isFuture());
        $nextLabel = 'Найближчих бронювань немає';

        if ($next !== null) {
            $nextLabel = 'Найближче о '.LocalTime::timeLabel($next->starts_at).', столик №'.$next->table->number;
        }

        $stats = [
            Stat::make('Бронювання на сьогодні', $reservations->count())
                ->description($nextLabel),
            Stat::make('Гостей очікується', (int) $reservations->sum('guests_count'))
                ->description('за бронюваннями на сьогодні'),
            Stat::make('Зайнятість залу', $occupancy['percent'].' %')
                ->description("Зайнято столиків: {$occupancy['busy']} із {$occupancy['total']}"),
        ];

        if (self::isManagement()) {
            $noShows = DashboardReport::noShowRate(RevenueStats::MONTH);

            $stats[] = Stat::make('Частка неявок за 30 днів', number_format($noShows['percent'], 1, ',', ' ').' %')
                ->description("Не прийшли: {$noShows['no_shows']} із {$noShows['total']} бронювань");
        }

        return $stats;
    }

    protected function getColumns(): int|array
    {
        if (self::isManagement()) {
            return 4;
        }

        return 3;
    }

    private static function isManagement(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isManagement();
    }

    /**
     * Сигнал мовлення або запасне опитування (частина 2, п. 7.11): екран перечитує дані.
     */
    #[On('live-order')]
    #[On('live-call')]
    #[On('live-reservation')]
    #[On('live-slow')]
    public function refreshLive(): void {}
}
