<?php

namespace App\Providers;

use App\Events\StaffNotified;
use App\Models\User;
use App\Services\Payments\GatewayManager;
use App\Services\Payments\PaymentGateway;
use App\Support\Live;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Translatable\Facades\Translatable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Шлюз для нових платежів задає PAYMENT_GATEWAY (частина 2, п. 6.1)
        $this->app->bind(PaymentGateway::class, fn () => $this->app->make(GatewayManager::class)->default());
    }

    public function boot(): void
    {
        // Запасні мови розведено: для написів інтерфейсу — APP_FALLBACK_LOCALE (en, бо в українському
        // перекладі Filament бракує частини рядків), а для вмісту з бази — основна мова закладу (uk).
        Translatable::fallback(fallbackLocale: array_key_first(config('seatly.locales')));

        // На робочому сервері всі адреси будуються з https, навіть якщо проксі не передав схему (частина 2, розділ 9)
        if ($this->app->isProduction()) {
            URL::forceHttps();
        }

        // Паролі персоналу: у розробці досить довжини, на робочому сервері — ще й літери різного регістру та цифри
        Password::defaults(function (): Password {
            $rule = Password::min(8);

            if ($this->app->isProduction()) {
                $rule = Password::min(10)->mixedCase()->numbers();
            }

            return $rule;
        });

        // Адмін-панель підключається до Reverb власним Echo від Filament; без мовлення він не вантажиться
        config(['filament.broadcasting.echo' => Live::echoOptions()]);

        // Сповіщення зберігається через чергу, тож сигнал дзвіночку йде не з місця надсилання,
        // а коли запис уже є в базі — інакше дзвіночок перечитав би старий список
        Event::listen(function (NotificationSent $event): void {
            if ($event->channel === 'database' && $event->notifiable instanceof User) {
                Live::announce(new StaffNotified($event->notifiable->id), 'bell:'.$event->notifiable->id);
            }
        });

        // Платне бронювання й правила попереднього замовлення змінює лише власник (частина 2, п. 3.6)
        Gate::define('manage-booking-payments', fn (User $user) => $user->isOwner());
    }
}
