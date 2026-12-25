@props(['label'])

<div class="flex justify-between gap-4 border-t border-ink/18 py-3">
    <dt class="shrink-0 text-ink-soft">{{ $label }}</dt>
    <dd {{ $attributes->class('min-w-0 text-right font-semibold break-words') }}>{{ $slot }}</dd>
</div>
