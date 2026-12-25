@php
    use App\Support\Money;
@endphp

{{-- Підставна платіжна сторінка замість Monobank (частина 2, п. 6.5). Свідомо не схожа на банк: щоб ніхто не ввів тут картку --}}
<x-layouts::app :title="__('payment.fake.title')" noindex>
    <div class="container-site max-w-xl pt-12 lg:pt-18">
        <div class="rounded-panel border-2 border-dashed border-warning p-6 sm:p-10">
            <x-badge>TEST</x-badge>
            <h1 class="mt-4 text-[clamp(2.125rem,5vw,3rem)] leading-[1.05]">{{ __('payment.fake.title') }}</h1>
            <p class="mt-3 text-ink-soft">{{ __('payment.fake.text') }}</p>

            @if ($payment->reservation)
                <p class="mt-7 text-ink-soft">{{ __('payment.invoice.reservation', ['code' => $payment->reservation->code]) }}</p>
            @else
                <p class="mt-7 text-ink-soft">{{ __('payment.invoice.destination', ['number' => $payment->order->number, 'table' => $payment->order->table->number]) }}</p>
            @endif
            <p class="mt-1 flex items-baseline justify-between gap-4">
                <span class="font-semibold">{{ __('payment.fake.amount') }}</span>
                <span class="font-display text-[2.5rem] leading-tight font-medium whitespace-nowrap">{{ Money::format($payment->total()) }}</span>
            </p>

            <form method="POST" action="{{ route('fake-pay.submit', ['payment' => $payment->id]) }}" class="mt-6 flex flex-col gap-2">
                @csrf
                <x-button type="submit" name="action" value="success" size="lg">{{ __('payment.fake.success') }}</x-button>
                <x-button type="submit" name="action" value="failure" size="lg" variant="secondary">{{ __('payment.fake.failure') }}</x-button>
                <x-button type="submit" name="action" value="leave" variant="text">{{ __('payment.fake.leave') }}</x-button>
            </form>
        </div>
    </div>
</x-layouts::app>
