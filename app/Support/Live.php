<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\DiningTable;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

use function Illuminate\Support\defer;

/**
 * Оновлення екранів у реальному часі через Laravel Reverb (частина 2, п. 7.11).
 * Мовлення — сигнал «дані змінилися»: самі дані екран перечитує з сервера зі своїми правами,
 * тож у канал не потрапляє нічого, крім назви події.
 */
final class Live
{
    public const STAFF_HALL = 'staff.hall';

    public const STAFF_KITCHEN = 'staff.kitchen';

    public const STAFF_PAYMENTS = 'staff.payments';

    // Скільки секунд після невдалої спроби сервер мовлення вважається вимкненим і сигнали не надсилаються
    private const DOWN_SECONDS = 15;

    private const DOWN_KEY = 'live:down';

    /**
     * Без Reverb проєкт працює як раніше: екрани оновлюються опитуванням.
     */
    public static function enabled(): bool
    {
        return config('broadcasting.default') === 'reverb'
            && filled(config('broadcasting.connections.reverb.key'));
    }

    /**
     * Параметри підключення браузера. Вони беруться з конфігурації під час запиту, а не вшиваються
     * в зібрані скрипти, тож після зміни `.env` не треба перезбирати фронтенд.
     *
     * @return array<string, mixed>|null
     */
    public static function echoOptions(): ?array
    {
        if (! self::enabled()) {
            return null;
        }

        $options = config('broadcasting.connections.reverb.options');
        $port = (int) $options['port'];

        return [
            // Reverb розмовляє протоколом Pusher; порожній cluster потрібен самій бібліотеці pusher-js
            'broadcaster' => 'pusher',
            'key' => config('broadcasting.connections.reverb.key'),
            'cluster' => '',
            'wsHost' => $options['host'],
            'wsPort' => $port,
            'wssPort' => $port,
            'forceTLS' => $options['scheme'] === 'https',
            'enabledTransports' => ['ws', 'wss'],
            'disableStats' => true,
            'authEndpoint' => '/broadcasting/auth',
        ];
    }

    /**
     * Гість не входить у систему, тож приватний канал йому не авторизувати. Натомість назва каналу
     * виводиться з токена сторінки: підписатися може лише той, хто вже має посилання. Хеш — щоб сам токен
     * не потрапляв у журнали сервера мовлення.
     */
    public static function tableChannel(DiningTable $table): string
    {
        return 'table.'.self::secretName('table', $table->qr_token);
    }

    public static function reservationChannel(Reservation $reservation): string
    {
        return 'reservation.'.self::secretName('reservation', $reservation->token);
    }

    public static function paymentChannel(Payment $payment): string
    {
        return 'payment.'.self::secretName('payment', $payment->id);
    }

    /**
     * Канали персоналу, на які має право користувач; ті самі правила стоять у routes/channels.php.
     *
     * @return list<string>
     */
    public static function staffChannelsFor(?User $user): array
    {
        $channels = [];

        if ($user === null || ! $user->is_active) {
            return $channels;
        }

        if ($user->hasRole(UserRole::Owner, UserRole::Manager, UserRole::Waiter)) {
            $channels[] = self::STAFF_HALL;
        }

        if ($user->hasRole(UserRole::Owner, UserRole::Manager, UserRole::Kitchen)) {
            $channels[] = self::STAFF_KITCHEN;
        }

        if ($user->isManagement()) {
            $channels[] = self::STAFF_PAYMENTS;
        }

        return $channels;
    }

    /**
     * Налаштування для скрипта resources/js/live.js (атрибут data-live).
     *
     * @param  list<string>  $public  відкриті канали гостьових сторінок
     * @param  list<string>  $private  приватні канали персоналу
     * @param  int|null  $fallback  як часто опитувати, поки з'єднання немає, у секундах
     * @param  int|null  $keepAlive  як часто перечитувати екран навіть за живого з'єднання (те, що залежить від часу)
     * @return array<string, mixed>
     */
    public static function pageConfig(array $public = [], array $private = [], ?int $fallback = null, ?int $slowFallback = null, ?int $keepAlive = null): array
    {
        return [
            'echo' => self::echoOptions(),
            'public' => $public,
            'private' => $private,
            'fallback' => $fallback,
            'slowFallback' => $slowFallback,
            'keepAlive' => $keepAlive,
        ];
    }

    /**
     * Надсилає подію після відповіді (а в черзі й командах — після задачі): гість і офіціант не чекають
     * на сервер мовлення. Кілька змін однієї сутності за запит зливаються в один сигнал за ключем.
     */
    public static function announce(ShouldBroadcast $event, string $key): void
    {
        defer(fn () => self::send($event), 'live:'.$key);
    }

    private static function send(ShouldBroadcast $event): void
    {
        if (self::enabled() && Cache::has(self::DOWN_KEY)) {
            return;
        }

        try {
            event($event);
        } catch (Throwable $e) {
            // Сервер Reverb не запущено: сайт працює далі на опитуванні. Пауза — щоб кожна наступна
            // зміна не чекала на відмову з'єднання й не засмічувала журнал
            Cache::put(self::DOWN_KEY, true, self::DOWN_SECONDS);
            Log::warning('Сервер мовлення недоступний, екрани оновлюються опитуванням: '.$e->getMessage());
        }
    }

    private static function secretName(string $kind, string $secret): string
    {
        return substr(hash_hmac('sha256', $kind.'|'.$secret, (string) config('app.key')), 0, 32);
    }
}
