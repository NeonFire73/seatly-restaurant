@php
    use App\Services\SiteContent;
    use App\Support\Money;

    $hero = SiteContent::block('home.hero');
    $seatBlock = SiteContent::block('home.hall');
    $about = SiteContent::block('home.about');
    $how = SiteContent::block('home.how_it_works');
    $steps = array_filter([
        SiteContent::block('home.step_book'),
        SiteContent::block('home.step_preorder'),
        SiteContent::block('home.step_pay'),
    ]);
    $gallery = SiteContent::gallery();
    $contacts = SiteContent::contacts();

    // Фото, завантажене в адмінці, важливіше за вирізані тарілки демо-меню
    $showPlates = $plates !== [] && blank($hero?->image);
    $heroHasPicture = $showPlates || filled($hero?->image);
@endphp

<x-layouts::app seo="home" :schema="\App\Support\StructuredData::restaurant()" joined-footer>
    <div class="relative overflow-x-clip">
        {{-- 1. Перший екран --}}
        @if ($hero)
            <section @class([
                'container-site grid items-center gap-14 pt-9 pb-14 lg:gap-16 lg:pb-9',
                'lg:min-h-[min(calc(100vh-77px),820px)] lg:grid-cols-[minmax(0,1fr)_minmax(0,1.12fr)]' => $heroHasPicture,
                'lg:py-28' => ! $heroHasPicture,
            ])>
                <div class="rise max-w-2xl">
                    <h1 class="text-hero">{{ $hero->title }}</h1>
                    @if ($hero->subtitle)
                        <p class="mt-4 mb-6 max-w-[36ch] text-[1.0625rem] text-pretty text-ink-soft sm:mt-6.5 sm:mb-8.5 sm:text-[1.1875rem]">{{ $hero->subtitle }}</p>
                    @endif
                    <div class="flex flex-wrap gap-3 sm:gap-4">
                        <x-button size="lg" :href="$hero->button_url ?: locale_route('booking')" class="grow whitespace-nowrap max-sm:px-4.5 sm:grow-0">
                            {{ $hero->button_label ?: __('site.nav.book') }}
                        </x-button>
                        <x-button size="lg" variant="dark" :href="locale_route('menu')" class="grow whitespace-nowrap max-sm:px-4.5 sm:grow-0">
                            {{ __('site.nav.menu') }}
                        </x-button>
                    </div>
                </div>

                @if ($showPlates)
                    @php
                        $first = $plates[0]['dish'];
                    @endphp

                    <div class="table-top" x-data="heroPlate({{ count($plates) }})" x-on:scroll.window.passive="turn()">
                        <img class="herb -top-[8%] -right-[17%] w-[52%] rotate-18" src="{{ asset('images/home/herb-basil.svg') }}" alt="" width="460" height="480" decoding="async">
                        <img class="herb top-[3%] -left-[20%] w-[52%] -scale-x-100" src="{{ asset('images/home/herb-rosemary.svg') }}" alt="" width="520" height="330" decoding="async">
                        <img class="herb -right-[15%] -bottom-[13%] w-[48%] rotate-62" src="{{ asset('images/home/herb-dill.svg') }}" alt="" width="440" height="480" decoding="async">
                        <span class="ring"></span>
                        <span class="ring ring-second"></span>

                        <div class="plate" x-ref="plate">
                            @foreach ($plates as $index => $plate)
                                <img
                                    src="{{ asset('images/home/'.$plate['file'].'.webp') }}"
                                    alt="{{ $plate['dish']->name }}"
                                    width="{{ $plate['width'] }}"
                                    height="{{ $plate['height'] }}"
                                    decoding="async"
                                    @if ($index === 0) fetchpriority="high" @else loading="lazy" style="display: none" @endif
                                    x-show="current === {{ $index }} || leaving === {{ $index }}"
                                    x-bind:class="{ 'is-served': touched && current === {{ $index }}, 'is-cleared': leaving === {{ $index }} }"
                                >
                            @endforeach
                        </div>

                        @if (count($plates) > 1)
                            <div class="orbit" role="group" aria-label="{{ __('site.home.plates') }}">
                                @foreach ($plates as $index => $plate)
                                    <button
                                        type="button"
                                        x-show="current !== {{ $index }}"
                                        x-bind:style="spot({{ $index }})"
                                        x-on:click="serve({{ $index }})"
                                        aria-label="{{ __('site.home.show_plate', ['dish' => $plate['dish']->name]) }}"
                                        @style(['--x: 0.94; --y: -0.34' => $index === 1, '--x: 0.94; --y: 0.34' => $index === 2, 'display: none' => $index === 0])
                                    >
                                        <img src="{{ asset('images/home/'.$plate['file'].'-small.webp') }}" alt="" width="110" height="110" decoding="async" class="h-auto w-full">
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        <div class="absolute -bottom-[6%] -left-[4%] border border-line bg-surface sm:bottom-[3%] sm:-left-[2%] rounded-panel" aria-live="polite">
                            @foreach ($plates as $index => $plate)
                                <a
                                    href="{{ locale_route('menu') }}#cat-{{ $plate['dish']->category->slug }}"
                                    x-show="current === {{ $index }}"
                                    @style(['display: none' => $index !== 0])
                                    class="group block px-4 py-2.5 sm:px-5 sm:py-3.5"
                                >
                                    <span class="block font-display text-[1.3125rem] leading-tight font-medium group-hover:text-brand sm:text-2xl">{{ $plate['dish']->name }}</span>
                                    <span class="block font-semibold">{{ Money::format($plate['dish']->price) }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @elseif ($hero->image)
                    <x-picture :path="$hero->image" alt="" priority sizes="(min-width: 1024px) 50vw, 100vw" class="rounded-panel aspect-[4/3] w-full object-cover" width="960" height="720" />
                @endif
            </section>
        @else
            <h1 class="sr-only">{{ config('seatly.brand') }}</h1>
        @endif

        {{-- 2. Популярні страви й полиці категорій. Усі полиці вже на сторінці, фото схованих не завантажуються (lazy) --}}
        @if ($shelves !== [])
            <section class="container-site pt-4 pb-12 lg:pb-18" x-data="{ shelf: 0, switched: false }" aria-label="{{ __('site.home.popular') }}">
                <div class="mb-6 flex flex-wrap items-end justify-between gap-x-12 gap-y-6 lg:mb-9" data-reveal>
                    <div>
                        @foreach ($shelves as $index => $shelf)
                            <h2 class="text-section" x-show="shelf === {{ $index }}" @style(['display: none' => $index !== 0])>{{ $shelf['title'] }}</h2>
                        @endforeach
                        <p class="mt-3.5 max-w-[46ch] text-ink-soft" x-show="shelf === 0">{{ __('site.home.popular_note') }}</p>
                        <p class="mt-3.5 max-w-[46ch] text-ink-soft" x-show="shelf !== 0" style="display: none">{{ __('site.home.shelf_note') }}</p>
                    </div>

                    <div role="group" aria-label="{{ __('site.menu.categories') }}" class="flex gap-2 max-sm:-mx-5 max-sm:w-screen max-sm:overflow-x-auto max-sm:px-5 max-sm:py-1 max-sm:[scrollbar-width:none] sm:flex-wrap">
                        @foreach ($shelves as $index => $shelf)
                            <x-chip x-on:click="shelf = {{ $index }}; switched = true" :pressed="$index === 0" x-bind:aria-pressed="shelf === {{ $index }}">{{ $shelf['name'] }}</x-chip>
                        @endforeach
                    </div>
                </div>

                @foreach ($shelves as $index => $shelf)
                    <ul class="grid grid-cols-2 gap-3 sm:gap-6 lg:grid-cols-4" x-bind:class="{ 'shelf-in': switched }" x-show="shelf === {{ $index }}" @style(['display: none' => $index !== 0])>
                        @foreach ($shelf['dishes'] as $dish)
                            <li data-reveal style="--step: {{ $loop->index }}"><x-dish-card :dish="$dish" :href="locale_route('menu').'#cat-'.$dish->category->slug" /></li>
                        @endforeach
                    </ul>
                @endforeach

                <x-button size="lg" variant="dark" :href="locale_route('menu')" class="mt-9 max-sm:w-full">{{ __('site.home.popular_all') }}</x-button>
            </section>
        @endif

        {{-- 3. План залу зі справжньою зайнятістю найближчого вечора --}}
        @if ($seatBlock && $hall)
            @php
                $tableLabels = [];

                foreach ($hall['hall']->tables as $table) {
                    $tableLabels[$table->id] = [
                        'number' => $table->number,
                        'label' => __('booking.table.name', ['number' => $table->number]).', '.trans_choice('booking.table.seats', $table->seats),
                    ];
                }
            @endphp

            <section
                class="relative container-site grid items-center gap-8 pt-12 pb-18 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-18 lg:pb-28"
                aria-labelledby="hall-title"
                x-data="hallPreview(@js([
                    'date' => $hall['date'],
                    'time' => $hall['time'],
                    'free' => $hall['free'],
                    'tables' => $tableLabels,
                    // Ближче до вікон — перший у списку: його й пропонуємо
                    'order' => $hall['hall']->tables->sortBy([['y', 'desc'], ['id', 'asc']])->values()->modelKeys(),
                    'bookingUrl' => locale_route('booking'),
                    'words' => [
                        'free' => __('booking.table.state.free'),
                        'busy' => __('booking.table.state.busy'),
                        'status' => __('site.home.hall_status'),
                        'full' => __('site.home.hall_full'),
                        'book' => __('site.home.book_table'),
                        'bookAny' => __('site.nav.book'),
                    ],
                ]))"
            >
                <img class="herb -bottom-17 -left-17 hidden w-[min(400px,34vw)] rotate-10 lg:block" src="{{ asset('images/home/herb-rosemary.svg') }}" alt="" width="520" height="330" loading="lazy">

                <div class="relative" data-reveal>
                    <h2 id="hall-title" class="text-section">{{ $seatBlock->title }}</h2>
                    @if ($seatBlock->subtitle)
                        <p class="mt-5 mb-6 max-w-[42ch] text-lg text-pretty text-ink-soft">{{ $seatBlock->subtitle }}</p>
                    @endif
                    <x-booking.seat-key :tables="$hall['hall']->tables" class="mb-8.5" />
                    <x-button size="lg" :href="locale_route('booking')" x-bind:href="bookingLink" x-text="bookingLabel" rel="nofollow" class="max-sm:w-full">{{ __('site.nav.book') }}</x-button>
                </div>

                <div class="on-dark relative bg-river p-4 text-surface max-sm:-mx-5 sm:rounded-panel sm:p-8" data-reveal>
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-x-6 gap-y-1">
                        <p>{{ $hall['dateLabel'] }}</p>
                        <div role="group" aria-label="{{ __('booking.when.time') }}" class="flex gap-5.5">
                            @foreach ($hall['times'] as $time)
                                <button
                                    type="button"
                                    x-on:click="setTime('{{ $time }}')"
                                    x-bind:aria-pressed="time === '{{ $time }}'"
                                    aria-pressed="{{ json_encode($time === $hall['time']) }}"
                                    class="min-h-11 cursor-pointer border-y-2 border-transparent font-semibold text-white/72 transition-colors hover:text-surface aria-pressed:border-b-saffron aria-pressed:text-surface"
                                >{{ $time }}</button>
                            @endforeach
                        </div>
                    </div>
                    <x-booking.floor-plan
                        :hall="$hall['hall']"
                        :states="array_fill_keys($hall['free'][$hall['time']], 'free')"
                        mode="preview"
                        class="mx-auto max-w-[780px]"
                        x-intersect.once.threshold.35="$el.classList.add('plan-intro')"
                    />
                    <p class="mt-3 min-h-6 text-center" aria-live="polite" x-text="status"></p>
                </div>
            </section>
        @endif

        {{-- 4. Як це працює --}}
        @if ($how)
            <section class="container-site py-12 lg:py-18" aria-labelledby="how-title">
                <h2 id="how-title" class="text-section" data-reveal>{{ $how->title }}</h2>
                @if ($how->subtitle)
                    <p class="mt-3.5 text-lg text-ink-soft" data-reveal>{{ $how->subtitle }}</p>
                @endif
                <ol class="mt-9 grid gap-x-12 gap-y-9 md:grid-cols-3">
                    @foreach ($steps as $step)
                        <li class="border-t border-ink pt-5" data-reveal>
                            <h3 class="text-block">{{ $loop->iteration }}. {{ $step->title }}</h3>
                            <p class="mt-3 max-w-[40ch] text-ink-soft">{{ $step->body }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        {{-- 5. Коротко про ресторан --}}
        @if ($about)
            <section class="container-site grid items-center gap-x-18 gap-y-6 py-12 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:pt-18 lg:pb-28" aria-labelledby="about-title">
                @if ($about->image)
                    <x-picture :path="$about->image" alt="" sizes="(min-width: 1024px) 40vw, 100vw" class="aspect-[4/5] w-full rounded-panel object-cover max-lg:aspect-[4/3]" data-reveal width="960" height="1200" />
                    <div data-reveal>
                        <h2 id="about-title" class="text-section">{{ $about->title }}</h2>
                @else
                    <h2 id="about-title" class="self-start text-section" data-reveal>{{ $about->title }}</h2>
                    <div data-reveal>
                @endif
                    <div @class(['space-y-4 font-display text-[clamp(1.375rem,2.1vw,1.875rem)] leading-snug', 'mt-5' => $about->image])>
                        <x-site.paragraphs :text="$about->body" />
                    </div>
                    @if ($about->button_label)
                        <x-button variant="text" class="mt-5" :href="$about->button_url ?: locale_route('about')">{{ $about->button_label }}</x-button>
                    @endif
                </div>
            </section>
        @endif

        {{-- 6. Галерея --}}
        @if ($gallery->isNotEmpty())
            <section class="container-site pb-18 lg:pb-28" aria-labelledby="gallery-title">
                <h2 id="gallery-title" class="text-section" data-reveal>{{ __('site.home.gallery') }}</h2>
                <ul class="mt-9 grid grid-cols-2 gap-3 sm:gap-6 lg:grid-cols-3">
                    @foreach ($gallery as $photo)
                        <li class="overflow-hidden rounded-panel" data-reveal>
                            <x-picture :path="$photo->image" :alt="$photo->alt" sizes="(min-width: 1024px) 33vw, 50vw" class="aspect-square w-full object-cover transition-[scale] duration-600 ease-out hover:scale-105" width="480" height="480" />
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>

    {{-- 7. Адреса й години роботи; темне тло без шва переходить у підвал --}}
    <section class="on-dark relative bg-river text-surface" aria-labelledby="visit-title">
        <div class="container-site grid gap-x-18 gap-y-8 pt-16 pb-12 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:pt-26 lg:pb-18">
            <div data-reveal>
                <h2 id="visit-title" class="text-section">{{ __('site.home.visit') }}</h2>
                @if (SiteContent::address())
                    <address class="mt-5.5 mb-2 font-display text-[clamp(1.375rem,2.2vw,1.875rem)] leading-tight font-medium not-italic">{{ SiteContent::address() }}</address>
                @endif
                @if ($contacts['phone'])
                    <p><a href="tel:{{ preg_replace('/[^\d+]/', '', $contacts['phone']) }}" class="inline-flex min-h-11 items-center font-semibold underline decoration-1 underline-offset-6 hover:text-saffron">{{ $contacts['phone'] }}</a></p>
                @endif
                <p><a href="{{ locale_route('contacts') }}" class="inline-flex min-h-11 items-center font-semibold underline decoration-1 underline-offset-6 hover:text-saffron">{{ __('site.home.on_map') }}</a></p>
            </div>
            <x-site.hours grouped class="mt-1.5" data-reveal />
        </div>
    </section>
</x-layouts::app>
