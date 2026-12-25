@props(['tone' => 'neutral'])

@php
    $tones = [
        'neutral' => 'bg-muted text-ink',
        'outline' => 'border border-line text-ink-soft',
        'brand' => 'bg-river text-on-brand',
        'alert' => 'font-semibold text-brand !px-0',
    ];
@endphp

<span {{ $attributes->class('inline-flex items-center rounded-card px-2.5 py-1 text-[0.8125rem] leading-none font-medium '.$tones[$tone]) }}>{{ $slot }}</span>
