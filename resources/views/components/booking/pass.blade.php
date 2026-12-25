@props([
    'fee' => 0,
])

{{-- Підсумок вибору поруч із кожним кроком майстра: рядки — у слоті, кнопки — у слоті actions --}}
<aside {{ $attributes->class('rounded-panel bg-muted p-5 sm:p-7 lg:sticky lg:top-25') }} aria-labelledby="pass-title">
    <h2 id="pass-title" class="mb-4.5 text-block">{{ __('booking.pass.title') }}</h2>
    <dl class="mb-6">
        {{ $slot }}
        @if ($fee > 0)
            <x-booking.pass-row :label="__('booking.fee.label')">{{ \App\Support\Money::format($fee) }}</x-booking.pass-row>
        @endif
    </dl>
    <div class="flex flex-col gap-1">
        {{ $actions }}
    </div>
</aside>
