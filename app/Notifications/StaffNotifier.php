<?php

namespace App\Notifications;

use App\Enums\UserRole;
use App\Models\DiningTable;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Support\LocalTime;
use App\Support\Money;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;

/**
 * Сповіщення персоналу в адмін-панелі (дзвіночок) про бронювання (частина 2, п. 3.7), виклики офіціанта (п. 4.5)
 * й онлайн-оплати.
 */
final class StaffNotifier
{
    public static function reservationCreated(Reservation $reservation): void
    {
        self::send(
            Notification::make()
                ->title('Нове бронювання '.$reservation->code)
                ->body(self::summary($reservation))
                ->icon('heroicon-o-calendar-days')
                ->success(),
            $reservation->created_by,
        );
    }

    public static function reservationCancelled(Reservation $reservation, ?User $by): void
    {
        $who = 'гостем';

        if ($by !== null) {
            $who = 'працівником '.$by->name;
        }

        self::send(
            Notification::make()
                ->title('Бронювання '.$reservation->code.' скасовано '.$who)
                ->body(self::summary($reservation))
                ->icon('heroicon-o-x-circle')
                ->warning(),
            $by?->id,
        );
    }

    /**
     * Виклик зі сторінки столика (частина 2, п. 4.5): його мають побачити передусім офіціанти.
     */
    public static function waiterCalled(DiningTable $table): void
    {
        self::send(
            Notification::make()
                ->title('Столик №'.$table->number.' кличе офіціанта')
                ->body($table->hall->name)
                ->icon('heroicon-o-bell-alert')
                ->warning(),
            null,
            [UserRole::Owner, UserRole::Manager, UserRole::Waiter],
        );
    }

    /**
     * Гість сплатив рахунок онлайн (загальна частина, п. 3.3): офіціант замовлення має побачити це в панелі.
     */
    public static function orderPaid(Payment $payment): void
    {
        $order = $payment->order;
        $body = 'Замовлення № '.$order->number;

        if ($payment->tip_amount > 0) {
            $body .= ', чайові '.Money::format($payment->tip_amount, 'uk');
        }

        $users = User::query()
            ->where('is_active', true)
            ->where(function (Builder $query) use ($order): void {
                $query->whereIn('role', [UserRole::Owner, UserRole::Manager]);

                if ($order->waiter_id !== null) {
                    $query->orWhere('id', $order->waiter_id);
                }
            })
            ->get();

        Notification::make()
            ->title('Столик №'.$order->table->number.': сплачено онлайн '.Money::format($payment->amount, 'uk'))
            ->body($body)
            ->icon('heroicon-o-credit-card')
            ->success()
            ->sendToDatabase($users);
    }

    /**
     * За замовленням сплачено більше, ніж у рахунку (частина 2, п. 6.7): зайве має повернути менеджер.
     */
    public static function orderOverpaid(Payment $payment, int $overpaid): void
    {
        $order = $payment->order;

        self::send(
            Notification::make()
                ->title('Столик №'.$order->table->number.': переплата '.Money::format($overpaid, 'uk'))
                ->body('Замовлення № '.$order->number.' сплачено двічі. Поверніть зайве в розділі «Платежі» (платіж '.$payment->id.').')
                ->icon('heroicon-o-exclamation-triangle')
                ->danger(),
            null,
        );
    }

    /**
     * Гість сплатив бронювання: плату за нього, попереднє замовлення або обидва (частина 2, п. 3.7).
     */
    public static function reservationPaid(Payment $payment): void
    {
        $reservation = $payment->reservation;

        if ($reservation === null) {
            return;
        }

        $parts = [];

        if ($payment->booking_fee_amount > 0) {
            $parts[] = 'плата за бронювання '.Money::format($payment->booking_fee_amount, 'uk');
        }

        if ($payment->amount > 0) {
            $parts[] = 'попереднє замовлення '.Money::format($payment->amount, 'uk');
        }

        self::send(
            Notification::make()
                ->title('Бронювання '.$reservation->code.': сплачено онлайн '.Money::format($payment->total(), 'uk'))
                ->body(ucfirst(implode(', ', $parts)).'. '.self::summary($reservation))
                ->icon('heroicon-o-credit-card')
                ->success(),
            null,
        );
    }

    /**
     * Автоматичне повернення не вдалося: гроші має повернути людина з картки платежу.
     */
    public static function refundFailed(Payment $payment): void
    {
        self::send(
            Notification::make()
                ->title('Не вдалося автоматично повернути '.Money::format($payment->refundable(), 'uk'))
                ->body('Платіж '.$payment->id.'. Поверніть кошти вручну в розділі «Платежі».')
                ->icon('heroicon-o-exclamation-triangle')
                ->danger(),
            null,
        );
    }

    /**
     * Типово — власникам і менеджерам, крім того, хто сам виконав дію.
     *
     * @param  list<UserRole>  $roles
     */
    private static function send(Notification $notification, ?int $exceptUserId, array $roles = [UserRole::Owner, UserRole::Manager]): void
    {
        $users = User::query()
            ->whereIn('role', $roles)
            ->where('is_active', true)
            ->when($exceptUserId !== null, fn (Builder $query) => $query->whereKeyNot($exceptUserId))
            ->get();

        $notification->sendToDatabase($users);
    }

    private static function summary(Reservation $reservation): string
    {
        return sprintf(
            '%s о %s, столик №%s, гостей: %d, %s',
            LocalTime::of($reservation->starts_at)->format('d.m'),
            LocalTime::timeLabel($reservation->starts_at),
            $reservation->table->number,
            $reservation->guests_count,
            $reservation->guest_name,
        );
    }
}
