@php
    use App\Support\Localization;
@endphp

<ul {{ $attributes->class('flex items-center ') }} aria-label="{{ __('site.nav.language') }}">
    @foreach (config('seatly.locales') as $locale => $name)
        <li>
            <a
                href="{{ Localization::currentUrlFor($locale) }}"
                hreflang="{{ $locale }}"
                lang="{{ $locale }}"
                title="{{ $name }}"
                @if (app()->getLocale() === $locale) aria-current="true" @endif
                class="inline-flex size-11 items-center justify-center text-sm font-medium text-ink-soft transition-colors hover:text-brand aria-[current=true]:text-ink aria-[current=true]:underline aria-[current=true]:underline-offset-6"
            >
                <span class="sr-only">{{ $name }}</span>
                <span aria-hidden="true">{{ $locale === 'uk' ? 'UA' : strtoupper($locale) }}</span>
            </a>
        </li>
    @endforeach
</ul>
