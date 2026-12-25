<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Services\Reports\DashboardReport;
use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Attributes\On;

/**
 * Гроші (частина 2, п. 7.8) — лише власникові й менеджерові. Частку неявок показує ServiceStats.
 */
class RevenueStats extends StatsOverviewWidget
{
    // Період «за місяць» і частка неявок рахуються за стільки днів, разом із сьогоднішнім
    public const MONTH = 30;

    protected static ?int $sort = 2;

    // Див. коментар у ServiceStats
    protected static bool $isLazy = false;

    // Оновлюється за сигналом мовлення, а без нього — запасним опитуванням зі скрипта live.js
    protected ?string $pollingInterval = null;

    // Чотири картки в ряд, як і в ServiceStats над ними: обидва ряди мають однакову сітку без порожніх місць
    protected int|array|null $columns = 4;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isManagement();
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        return [
            Stat::make('Виторг за сьогодні', Money::format(DashboardReport::revenue(1), 'uk'))
                ->description('без чайових'),
            Stat::make('Виторг за 7 днів', Money::format(DashboardReport::revenue(7), 'uk'))
                ->description('без чайових'),
            Stat::make('Виторг за 30 днів', Money::format(DashboardReport::revenue(self::MONTH), 'uk'))
                ->description('без чайових'),
            Stat::make('Чайові за 30 днів', Money::format(DashboardReport::tips(self::MONTH), 'uk'))
                ->description('з онлайн-платежів'),
        ];
    }

    /**
     * Сигнал мовлення або запасне опитування (частина 2, п. 7.11): екран перечитує дані.
     */
    #[On('live-payment')]
    #[On('live-order')]
    #[On('live-slow')]
    public function refreshLive(): void {}
}
