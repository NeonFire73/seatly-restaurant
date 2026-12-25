@props([
    'id',
    'type' => 'text',
    'error' => null,
    'multiline' => false,
])

@php
    $invalid = $error !== null && $errors->has($error);
    $classes = 'w-full rounded-card border bg-surface px-4 text-base transition-colors placeholder:text-ink-soft focus:border-ink focus:outline-1 focus:outline-offset-0 focus:outline-ink';

    if ($invalid) {
        $classes .= ' border-danger';
    } else {
        $classes .= ' border-line';
    }
@endphp

@if ($multiline)
    <textarea
        id="{{ $id }}"
        aria-describedby="{{ $id }}-hint {{ $id }}-error"
        @if ($invalid) aria-invalid="true" @endif
        {{ $attributes->class($classes.' min-h-28 py-3') }}
    ></textarea>
@else
    <input
        id="{{ $id }}"
        type="{{ $type }}"
        aria-describedby="{{ $id }}-hint {{ $id }}-error"
        @if ($invalid) aria-invalid="true" @endif
        {{ $attributes->class($classes.' h-13') }}
    >
@endif
