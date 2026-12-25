@php
    use App\Services\SiteContent;

    $story = SiteContent::block('about.story');
    $kitchen = SiteContent::block('about.kitchen');
@endphp

<x-layouts::app seo="about">
    <div class="overflow-x-clip">
        <div class="relative container-site pt-10 pb-10 lg:pt-18 lg:pb-16">
            <img class="herb -top-4 right-5 hidden w-56 rotate-12 md:block lg:w-64" src="{{ asset('images/home/herb-basil.svg') }}" alt="" width="460" height="480" decoding="async">
            <div class="rise relative max-w-3xl">
                <h1 class="text-hero">{{ $story?->title ?? __('site.nav.about') }}</h1>
            </div>
        </div>

        @foreach ([$story, $kitchen] as $index => $block)
            @if ($block)
                <section class="container-site" @if ($index > 0) aria-labelledby="about-{{ $index }}" @endif>
                    <div class="grid items-start gap-x-18 gap-y-6 border-t border-line py-10 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:py-18">
                        <div data-reveal>
                            @if ($index > 0)
                                <h2 id="about-{{ $index }}" class="text-section">{{ $block->title }}</h2>
                            @endif
                            @if ($block->subtitle)
                                <p @class(['max-w-[24ch] font-display text-[clamp(1.375rem,2.4vw,2rem)] leading-snug', 'mt-4' => $index > 0])>{{ $block->subtitle }}</p>
                            @endif
                            @if ($block->image)
                                <x-picture :path="$block->image" alt="" :priority="$index === 0" sizes="(min-width: 1024px) 480px, 100vw" @class(['aspect-[4/3] w-full rounded-panel object-cover', 'mt-7' => $index > 0 || $block->subtitle]) width="960" height="720" />
                            @endif
                        </div>
                        <div class="max-w-[62ch] space-y-5 text-lg leading-relaxed" data-reveal>
                            <x-site.paragraphs :text="$block->body" />
                        </div>
                    </div>
                </section>
            @endif
        @endforeach

        <div class="container-site flex flex-wrap gap-4" data-reveal>
            <x-button size="lg" :href="locale_route('booking')">{{ __('site.nav.book') }}</x-button>
            <x-button size="lg" variant="dark" :href="locale_route('menu')">{{ __('site.nav.menu') }}</x-button>
        </div>
    </div>
</x-layouts::app>
