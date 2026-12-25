@props([
    // Назви кроків за порядком
    'steps',
    'current' => 1,
])

{{-- Індикатор кроків майстра: поточний позначає aria-current, пройдені — темна лінія й текст для програм читання з екрана --}}
<nav aria-label="{{ __('booking.steps.label') }}" {{ $attributes }}>
    <p class="mb-3 text-ink-soft sm:hidden" aria-hidden="true">
        {{ __('booking.steps.of', ['current' => $current, 'total' => count($steps)]) }}:
        <span class="font-semibold text-ink">{{ $steps[$current - 1] }}</span>
    </p>

    <ol class="flex gap-1.5 sm:gap-7">
        @foreach ($steps as $index => $label)
            @php($number = $index + 1)
            <li
                @if ($number === $current) aria-current="step" @endif
                @class([
                    'flex-1 border-t-2 sm:pt-3',
                    'border-brand font-semibold' => $number === $current,
                    'border-ink font-medium' => $number < $current,
                    'border-line font-medium text-ink-soft' => $number > $current,
                ])
            >
                <span class="max-sm:sr-only">{{ $label }}</span>
                @if ($number < $current)
                    <span class="sr-only">{{ __('booking.steps.done') }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
