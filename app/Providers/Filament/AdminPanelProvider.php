<?php

namespace App\Providers\Filament;

use App\Filament\Livewire\StaffNotifications;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            // Профіль потрібен заради двофакторної автентифікації: працівник вмикає її сам (частина 2, розділ 7).
            // Обов'язковою її не зроблено, інакше демо-записи з README не змогли б увійти за самим паролем
            ->profile()
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable(),
            ])
            ->brandName('Seatly')
            // Вужча за типові 20rem: більше місця таблицям, щоб вони вміщалися без горизонтального прокручування
            ->sidebarWidth('17rem')
            ->colors([
                // Шкала задана вручну: Color::hex() лише бере відтінок і будує бліду шкалу, на якій кнопки
                // виходили блакитними з темним текстом. Фірмовий #1D4ED8 стоїть на 600 — саме цей
                // ступінь Filament бере для тла кнопок, позначок і посилань в обох темах
                'primary' => [
                    50 => '#eff6ff',
                    100 => '#dbeafe',
                    200 => '#bfdbfe',
                    300 => '#93c5fd',
                    400 => '#60a5fa',
                    500 => '#2563eb',
                    600 => '#1d4ed8',
                    700 => '#1e40af',
                    800 => '#1e3a8a',
                    900 => '#1a3070',
                    950 => '#172554',
                ],
            ])
            // Оформлення навігації й темно-синя темна тема; після стилів Filament, щоб їх перекривати
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn () => view('filament.theme'))
            // Дзвіночок зі сповіщеннями про нові й скасовані бронювання (частина 2, п. 3.7)
            // Типовий напис порожньої таблиці складається з назви розділу («Не знайдено Платежі») і не узгоджується
            ->bootUsing(function (): void {
                Table::configureUsing(fn (Table $table) => $table
                    ->emptyStateHeading('Тут поки нічого немає')
                    ->emptyStateDescription('Якщо ввімкнено пошук, фільтр чи вкладку — спробуйте їх змінити.'));
            })
            // Дзвіночок оновлюється за сигналом мовлення; запасне опитування веде скрипт live.js (частина 2, п. 7.11)
            ->databaseNotifications(livewireComponent: StaffNotifications::class)
            ->databaseNotificationsPolling(null)
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('filament.live'))
            ->navigationGroups([
                'Меню',
                'Зали та столики',
                'Контент сайту',
                'Керування',
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
