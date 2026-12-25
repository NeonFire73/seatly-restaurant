@php
    // Сторінка помилки не звертається до бази: вона має відкритися, навіть коли база недоступна
    $code = (string) $code;
    $homeUrl = url(app()->getLocale() === \App\Support\Localization::main() ? '/' : app()->getLocale());
@endphp

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>{{ __('site.errors.'.$code.'.title') }} — {{ config('seatly.brand') }}</title>
        @vite(['resources/css/app.css'])
    </head>
    <body class="flex min-h-screen flex-col bg-surface font-sans text-ink antialiased">
        <header class="border-b border-line">
            <div class="container-site flex h-16 items-center md:h-19">
                <a href="{{ $homeUrl }}" class="inline-flex min-h-11 items-center font-display text-[2rem] leading-none font-medium tracking-[-0.02em]">Seatly</a>
            </div>
        </header>

        <main class="container-site flex flex-1 flex-col items-start justify-center py-20">
            <p class="font-display text-[clamp(6rem,18vw,13rem)] leading-[0.85] font-medium text-saffron" aria-hidden="true">{{ $code }}</p>
            <h1 class="mt-8 text-title">{{ __('site.errors.'.$code.'.title') }}</h1>
            <p class="mt-4 text-lg text-ink-soft">{{ __('site.errors.'.$code.'.text') }}</p>
            <x-button size="lg" class="mt-8" :href="$homeUrl">{{ __('site.errors.home') }}</x-button>
        </main>

        <footer class="bg-river text-white/78">
            <p class="container-site py-7 text-sm">{{ __('site.demo_notice') }}</p>
        </footer>
    </body>
</html>
