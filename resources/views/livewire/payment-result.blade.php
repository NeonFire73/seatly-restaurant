@php
    use App\Enums\PaymentStatus;
    use App\Support\Live;
    use App\Support\Money;

    $payment = $this->payment;
    $status = $payment->status;
    $reservation = $payment->reservation;

    // Платіж за бронювання веде назад на сторінку бронювання, платіж за рахунок — на сторінку столика
    if ($reservation !== null) {
        $backUrl = locale_route('reservation.show', ['token' => $reservation->token]);
        $backLabel = __('payment.result.back_reservation');
    } else {
        $backUrl = locale_route('table.show', ['token' => $payment->order->table->qr_token]);
        $backLabel = __('payment.result.back');
    }

    // «Створено» після повернення гостя означає, що він пішов із платіжної сторінки, не заплативши
    $state = match ($status) {
        PaymentStatus::Created => 'unfinished',
        PaymentStatus::Processing => 'pending',
        PaymentStatus::Success => 'success',
        PaymentStatus::Failure => 'failure',
        PaymentStatus::Expired => 'expired',
        PaymentStatus::Refunded => 'refunded',
    };

    $icon = match ($state) {
        'success' => 'check',
        'failure', 'expired' => 'alert',
        default => 'clock',
    };

    $iconTone = match ($state) {
        'success' => 'bg-success text-on-brand',
        'failure', 'expired' => 'bg-danger text-on-brand',
        default => 'bg-muted text-ink',
    };

    // Поки платіж у дорозі: без з'єднання статус запитується кожні 3 секунди, зі з'єднанням — рідше,
    // як страховка на випадок загубленого вебхука
    $liveFallback = null;
    $liveKeepAlive = null;

    if ($status->isPending()) {
        $liveFallback = 3;
        $liveKeepAlive = 10;
    }
@endphp

<div class="container-site max-w-xl pt-12 lg:pt-18" data-live="{{ json_encode(Live::pageConfig(public: [Live::paymentChannel($payment)], fallback: $liveFallback, keepAlive: $liveKeepAlive)) }}">
    <div
        class="rounded-panel border border-line p-6 sm:p-10"
        role="status"
        aria-live="polite"
    >
        <span class="flex size-14 items-center justify-center rounded-full {{ $iconTone }}">
            <x-site.icon :name="$icon" class="size-7" />
        </span>

        <h1 class="mt-6 text-[clamp(2.125rem,5vw,3rem)] leading-[1.05]">{{ __('payment.result.'.$state.'_title') }}</h1>
        @if ($reservation !== null && $state === 'success')
            @if ($reservation->guest_email !== null)
                <p class="mt-3 text-lg text-ink-soft">{{ __('payment.result.success_text_reservation') }}</p>
            @else
                <p class="mt-3 text-lg text-ink-soft">{{ __('payment.result.success_text_no_email') }}</p>
            @endif
            <p class="mt-5 text-ink-soft">{{ __('booking.summary.code') }}</p>
            <p class="font-display text-[2rem] leading-tight font-medium tracking-widest">{{ $reservation->code }}</p>
        @else
            <p class="mt-3 text-lg text-ink-soft">{{ __('payment.result.'.$state.'_text') }}</p>
        @endif

        <dl class="mt-7 divide-y divide-line border-t border-line *:py-3">
            @if ($payment->booking_fee_amount > 0)
                <div class="flex justify-between gap-4">
                    <dt class="text-ink-soft">{{ __('booking.fee.label') }}</dt>
                    <dd class="font-semibold">{{ Money::format($payment->booking_fee_amount) }}</dd>
                </div>
            @endif
            @if ($reservation === null)
                <div class="flex justify-between gap-4">
                    <dt class="text-ink-soft">{{ __('payment.result.bill') }}</dt>
                    <dd class="font-semibold">{{ Money::format($payment->amount) }}</dd>
                </div>
            @elseif ($payment->amount > 0)
                <div class="flex justify-between gap-4">
                    <dt class="text-ink-soft">{{ __('booking.preorder.title') }}</dt>
                    <dd class="font-semibold">{{ Money::format($payment->amount) }}</dd>
                </div>
            @endif
            @if ($payment->tip_amount > 0)
                <div class="flex justify-between gap-4">
                    <dt class="text-ink-soft">{{ __('payment.result.tip') }}</dt>
                    <dd class="font-semibold">{{ Money::format($payment->tip_amount) }}</dd>
                </div>
            @endif
            <div class="flex items-baseline justify-between gap-4">
                @if ($state === 'success')
                    <dt class="font-semibold">{{ __('payment.result.total') }}</dt>
                @else
                    <dt class="font-semibold">{{ __('payment.result.to_pay') }}</dt>
                @endif
                <dd class="font-display text-[2rem] leading-tight font-medium">{{ Money::format($payment->total()) }}</dd>
            </div>
        </dl>

        <div class="mt-5 flex flex-col gap-3">
            @if ($state === 'success')
                <x-button size="lg" :href="locale_route('payment.receipt', ['payment' => $payment->id])" target="_blank" rel="noopener">{{ __('payment.result.receipt') }}</x-button>
                <x-button size="lg" variant="secondary" :href="$backUrl">{{ $backLabel }}</x-button>
                @if ($reservation !== null)
                    <x-button variant="text" :href="locale_route('reservation.calendar', ['token' => $reservation->token])">
                        <x-site.icon name="calendar" class="size-4" />
                        {{ __('booking.done.calendar') }}
                    </x-button>
                @endif
            @elseif ($state === 'unfinished')
                @if ($payment->page_url !== null)
                    <x-button size="lg" :href="$payment->page_url">{{ __('payment.result.continue') }}</x-button>
                @endif
                <x-button size="lg" variant="secondary" :href="$backUrl">{{ $backLabel }}</x-button>
            @elseif ($state === 'failure' || $state === 'expired')
                <x-button size="lg" :href="$backUrl">{{ __('payment.result.retry') }}</x-button>
            @elseif ($state === 'refunded')
                <x-button size="lg" variant="secondary" :href="$backUrl">{{ $backLabel }}</x-button>
            @endif
        </div>
    </div>
</div>
