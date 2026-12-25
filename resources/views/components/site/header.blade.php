@php
    $links = [
        'menu' => __('site.nav.menu'),
        'about' => __('site.nav.about'),
        'contacts' => __('site.nav.contacts'),
    ];
    $currentRoute = \App\Support\Localization::stripLocalePrefix((string) request()->route()?->getName());
@endphp

{{-- Шапка закріплена, кнопка «Забронювати» видима завжди, зокрема на телефоні (частина 1, п. 5.1) --}}
<header x-data="{ open: false }" @keydown.escape.window="open = false" class="sticky top-0 z-40 border-b border-line bg-surface">
    <div class="container-site flex h-16 items-center gap-3 sm:gap-4 md:h-19">
        <x-site.logo />

        <nav aria-label="{{ __('site.nav.main') }}" class="ml-5 hidden self-stretch md:block">
            <ul class="flex h-full items-stretch gap-7">
                @foreach ($links as $route => $label)
                    <li>
                        <a
                            href="{{ locale_route($route) }}"
                            @if ($currentRoute === $route) aria-current="page" @endif
                            class="inline-flex h-full items-center border-y-2 border-transparent font-medium transition-colors hover:text-brand aria-[current=page]:border-b-brand"
                        >{{ $label }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="ml-auto flex items-center gap-2">
            <x-site.lang-switcher class="hidden sm:flex" />

            <x-button :href="locale_route('booking')" class="max-sm:px-4">
                {{ __('site.nav.book') }}
            </x-button>

            <button
                type="button"
                class="inline-flex size-11 items-center justify-center hover:text-brand md:hidden"
                @click="open = ! open"
                :aria-expanded="open.toString()"
                aria-controls="mobile-nav"
            >
                <span class="sr-only" x-text="open ? @js(__('site.nav.close_menu')) : @js(__('site.nav.open_menu'))">{{ __('site.nav.open_menu') }}</span>
                <x-site.icon name="menu" x-show="! open" />
                <x-site.icon name="x" x-show="open" x-cloak />
            </button>
        </div>
    </div>

    <nav id="mobile-nav" x-show="open" x-cloak x-transition.opacity.duration.150ms aria-label="{{ __('site.nav.main') }}" class="border-t border-line bg-surface md:hidden">
        <ul class="container-site flex flex-col py-2">
            @foreach ($links as $route => $label)
                <li>
                    <a href="{{ locale_route($route) }}" @if ($currentRoute === $route) aria-current="page" @endif class="flex min-h-14 items-center font-display text-2xl font-medium aria-[current=page]:text-brand">{{ $label }}</a>
                </li>
            @endforeach
            <li class="border-t border-line pt-3 pb-2">
                <x-site.lang-switcher />
            </li>
        </ul>
    </nav>
</header>
