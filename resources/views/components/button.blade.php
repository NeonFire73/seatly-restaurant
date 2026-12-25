@props([
    'variant' => 'primary',
    'href' => null,
    'type' => 'button',
    'size' => 'md',
])

@php
    // Цегляний — лише в головної дії; «dark» — рівноправна сусідка на світлому тлі (частина 1, п. 2.2)
    $variants = [
        'primary' => 'bg-brand text-on-brand hover:bg-brand-hover disabled:bg-[#dcdeda] disabled:text-[#5b686b]',
        'dark' => 'bg-river text-on-brand hover:bg-river-deep disabled:bg-[#dcdeda] disabled:text-[#5b686b]',
        // Рамка кольору тексту: та сама кнопка працює і на білому, і на темному тлі
        'secondary' => 'border border-current hover:border-ink hover:bg-ink hover:text-surface disabled:opacity-50',
        'text' => 'underline decoration-1 underline-offset-6 hover:text-brand disabled:opacity-50',
    ];

    $sizes = [
        'md' => 'min-h-11.5 px-5.5 text-base',
        'lg' => 'min-h-13.5 px-7 text-base',
    ];

    // Текстова кнопка без бічних відступів вирівнюється з текстом поруч; висота лишається 44 px для зручного натискання
    if ($variant === 'text') {
        $sizes = [
            'md' => 'min-h-11 text-base',
            'lg' => 'min-h-13.5 text-base',
        ];
    }

    $classes = 'inline-flex cursor-pointer items-center justify-center gap-2 rounded-card text-center font-semibold transition-[color,background-color,border-color,scale] duration-200 active:scale-97 disabled:pointer-events-none '
        .$variants[$variant].' '.$sizes[$size];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
