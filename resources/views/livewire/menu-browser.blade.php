<div x-data="menuNav">
    {{-- Пошук і фільтри --}}
    <div class="pointer-events-none relative z-10 container-site pb-9 lg:pb-12">
        <div class="pointer-events-auto flex flex-wrap items-center gap-x-7 gap-y-4 lg:max-w-[calc(100%-25rem)]">
        <div class="relative w-full sm:w-80">
            <label for="menu-search" class="sr-only">{{ __('site.menu.search') }}</label>
            <x-site.icon name="search" class="pointer-events-none absolute top-1/2 left-0 size-5 -translate-y-1/2 text-brand" />
            <input
                id="menu-search"
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="{{ __('site.menu.search_placeholder') }}"
                maxlength="60"
                autocomplete="off"
                class="h-12 w-full border-b border-ink bg-transparent pl-8 text-base placeholder:text-ink-soft focus:border-brand focus:shadow-[0_1px_0_var(--color-brand)] focus:outline-none"
            >
        </div>

        <fieldset class="flex flex-wrap items-center gap-2">
            <legend class="sr-only">{{ __('site.menu.filters') }}</legend>
            @foreach ($tagOptions as $tag)
                <label class="cursor-pointer">
                    <input type="checkbox" wire:model.live="tags" value="{{ $tag->value }}" class="peer sr-only">
                    <span class="inline-flex min-h-11 items-center rounded-card border border-line bg-surface px-4 font-medium transition-colors peer-checked:border-brand peer-checked:bg-brand peer-checked:text-on-brand peer-focus-visible:outline-2 peer-focus-visible:outline-offset-3 peer-focus-visible:outline-brand hover:border-brand">
                        {{ __('site.tags.'.$tag->value) }}
                    </span>
                </label>
            @endforeach

            {{-- На телефоні панель розкривається в потоці на всю ширину, щоб не вилізти за правий край екрана --}}
            {{-- wire:ignore.self: інакше після кожної галочки Livewire морфить <details> без атрибута open і панель закривається --}}
            <details wire:ignore.self class="relative open:basis-full sm:open:basis-auto" x-data @click.outside="$el.removeAttribute('open')">
                <summary class="inline-flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-card border border-line bg-surface px-4 font-medium transition-colors hover:border-brand [&::-webkit-details-marker]:hidden">
                    <x-site.icon name="filter" class="size-4" />
                    {{ __('site.menu.without') }}
                    @if (count($without))
                        <x-badge tone="neutral">{{ count($without) }}</x-badge>
                    @endif
                </summary>
                <div class="z-30 mt-2 rounded-panel border border-ink bg-surface p-5 sm:absolute sm:left-0 sm:w-80">
                    <p class="mb-3 text-ink-soft">{{ __('site.menu.without_hint') }}</p>
                    <div class="grid grid-cols-2 gap-x-3 gap-y-1">
                        @foreach ($allergenOptions as $allergen)
                            <label class="flex min-h-10 cursor-pointer items-center gap-2.5 text-[0.9375rem]">
                                <input type="checkbox" wire:model.live="without" value="{{ $allergen->value }}" class="size-4.5 accent-brand">
                                {{ \Illuminate\Support\Str::ucfirst(__('site.allergens.'.$allergen->value)) }}
                            </label>
                        @endforeach
                    </div>
                </div>
            </details>

            @if ($this->hasFilters())
                <x-button variant="text" wire:click="resetFilters" class="ml-2">{{ __('site.menu.reset') }}</x-button>
            @endif
        </fieldset>
        </div>
    </div>

    @php
        // Гілочки з першого екрана головної: по черзі виглядають з-за країв розділів
        $herbs = [
            ['file' => 'herb-rosemary', 'width' => 520, 'height' => 330, 'class' => '-right-44 top-6 w-96 rotate-12'],
            ['file' => 'herb-basil', 'width' => 460, 'height' => 480, 'class' => '-left-56 -bottom-20 w-96 -rotate-18'],
            ['file' => 'herb-dill', 'width' => 440, 'height' => 480, 'class' => '-right-48 -top-10 w-88 rotate-62'],
        ];
    @endphp

    @if ($this->categories->isEmpty())
        <p class="container-site border-t border-line py-18 text-lg" role="status">{{ __('site.menu.nothing_found') }}</p>
    @else
        {{-- Стрічка категорій прилипає під шапкою; активна виділяється під час прокрутки (menuNav в app.js) --}}
        <nav aria-label="{{ __('site.menu.categories') }}" class="on-dark sticky top-16.25 z-30 bg-brand text-on-brand md:top-19.25">
            {{-- Бічний відступ менший на поле кнопки: перша назва стоїть на одній лінії з текстом сторінки --}}
            <ul x-ref="strip" class="relative container-site flex gap-1 overflow-x-auto px-1 py-2 [scrollbar-width:none]">
                @foreach ($this->categories as $category)
                    <li class="shrink-0">
                        <a
                            href="#cat-{{ $category->slug }}"
                            :aria-current="active === '{{ $category->slug }}' && 'true'"
                            class="inline-flex min-h-11 items-center rounded-card px-4 font-medium transition-colors duration-300 hover:bg-white/15 focus-visible:-outline-offset-3 aria-[current=true]:bg-surface aria-[current=true]:text-brand aria-[current=true]:outline-brand"
                        >{{ $category->name }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        {{-- Поки сервер добирає страви за фільтром, список тьмяніє: видно, що натискання прийнято --}}
        <div class="container-site transition-opacity duration-200" wire:loading.class="opacity-45" wire:target="search, tags, without, resetFilters">
            @foreach ($this->categories as $category)
                @php
                    $withPhoto = $category->dishes->filter(fn ($dish) => filled($dish->image));
                    $cover = $withPhoto->firstWhere('is_popular', true) ?? $withPhoto->first();
                @endphp

                {{-- Велике фото ліворуч міняється разом зі стравою, на яку гість навів курсор чи перейшов клавіатурою (dishPhoto в app.js) --}}
                <section
                    id="cat-{{ $category->slug }}"
                    wire:key="cat-{{ $category->id }}"
                    x-data="dishPhoto"
                    x-intersect:enter.margin.-35%.0px.-60%.0px="active = '{{ $category->slug }}'"
                    @class([
                        'relative isolate grid gap-x-20 gap-y-8 border-b border-line py-10 last:border-0 sm:py-12 lg:py-22',
                        'lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]' => $cover,
                    ])
                    aria-labelledby="cat-title-{{ $category->id }}"
                >
                    @php
                        $herb = $herbs[$loop->index % count($herbs)];
                    @endphp
                    <img @class(['herb -z-10 hidden lg:block', $herb['class']]) src="{{ asset('images/home/'.$herb['file'].'.svg') }}" alt="" width="{{ $herb['width'] }}" height="{{ $herb['height'] }}" loading="lazy">

                    @if ($cover)
                        {{-- Фото веде браузер: без wire:ignore відкриття деталей страви повертало б першу. Інше перше фото (після фільтра) — інший ключ --}}
                        <figure wire:ignore wire:key="photo-{{ $category->id }}-{{ $cover->id }}" class="hidden self-start lg:sticky lg:top-40 lg:block" aria-hidden="true" data-reveal>
                            {{-- Зсунута рамка — відгук кіл довкола тарілки на головній --}}
                            <div class="relative mb-6 before:absolute before:inset-0 before:translate-3 before:rounded-panel before:border-[1.5px] before:border-brand">
                                <div class="relative overflow-hidden rounded-panel bg-muted">
                                    <x-picture :path="$cover->image" alt="" sizes="480px" x-ref="photo" class="aspect-[4/5] max-h-[calc(100vh-230px)] w-full object-cover" width="480" height="600" />
                                </div>
                            </div>
                            <figcaption x-ref="caption" class="mt-2.5 text-[0.9375rem] text-ink-soft">{{ $cover->name }}</figcaption>
                        </figure>
                    @endif

                    <div>
                        <h2 id="cat-title-{{ $category->id }}" class="mb-5.5 text-section" data-reveal>{{ $category->name }}</h2>
                        <ul>
                            @foreach ($category->dishes as $dish)
                                <x-dish-row :dish="$dish" wire:key="dish-{{ $dish->id }}" />
                            @endforeach
                        </ul>
                    </div>
                </section>
            @endforeach
        </div>
    @endif

    <x-dish-dialog />
</div>
