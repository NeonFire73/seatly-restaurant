@props([
    'pressed' => false,
])

{{-- Кнопка-перемикач: категорія, зал, фільтр. Стан — aria-pressed, його ж може змінювати Alpine --}}
<button
    type="button"
    aria-pressed="{{ json_encode($pressed) }}"
    {{ $attributes->class('inline-flex min-h-11 shrink-0 cursor-pointer items-center gap-2 rounded-card border border-line px-4 font-medium transition-colors duration-200 hover:border-ink aria-pressed:border-ink aria-pressed:bg-ink aria-pressed:text-surface') }}
>{{ $slot }}</button>
