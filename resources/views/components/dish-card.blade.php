@props([
    'dish',
    // Куди веде картка; без адреси — просто показ
    'href' => null,
])

@php
    /** @var \App\Models\Dish $dish */
    $available = $dish->is_available;
@endphp

{{-- Картка страви на головній: увесь прямокутник — одне посилання на категорію в меню --}}
<article {{ $attributes->class('group relative flex h-full flex-col overflow-hidden rounded-panel border border-line bg-surface transition-[translate,border-color] duration-300 ease-out hover:-translate-y-1.5 hover:border-river') }}>
    <div class="aspect-[4/3] overflow-hidden bg-muted">
        @if ($dish->image)
            <x-picture :path="$dish->image" alt="" sizes="(min-width: 1024px) 300px, 50vw" @class(['size-full object-cover transition-[scale] duration-600 ease-out group-hover:scale-106', 'opacity-60 grayscale' => ! $available]) width="480" height="360" />
        @else
            <div class="flex size-full flex-col items-center justify-center gap-2 text-ink-soft">
                <x-site.icon name="plate" class="size-10" />
                <span class="text-xs">{{ __('site.menu.photo_soon') }}</span>
            </div>
        @endif
    </div>

    <div class="flex flex-1 flex-col px-3 pt-3 pb-3.5 sm:px-5 sm:pt-4.5 sm:pb-5">
        <h3 class="text-[1.1875rem] transition-colors duration-200 group-hover:text-brand sm:text-2xl">
            @if ($href)
                <a href="{{ $href }}" class="after:absolute after:inset-0 after:content-['']">{{ $dish->name }}</a>
            @else
                {{ $dish->name }}
            @endif
        </h3>

        @if ($dish->description)
            <p class="mt-2 hidden text-[0.9375rem] leading-normal text-ink-soft sm:block">{{ $dish->description }}</p>
        @endif

        <div class="mt-auto flex flex-wrap items-baseline justify-between gap-x-3 pt-3 sm:pt-4.5">
            <span class="text-[1.0625rem] font-semibold whitespace-nowrap sm:text-[1.1875rem]">{{ \App\Support\Money::format($dish->price) }}</span>
            @if (! $available)
                <span class="text-sm font-semibold text-brand">{{ __('site.menu.unavailable') }}</span>
            @elseif ($dish->weight && $dish->unit)
                <span class="text-sm text-ink-soft">{{ $dish->weight }} {{ __('site.units.'.$dish->unit->value) }}</span>
            @endif
        </div>
    </div>
</article>
