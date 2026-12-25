{{-- Деталі страви (частина 1, п. 5.2). Дані вже лежать у рядку меню (x-dish-row) і приходять подією dish-open,
     тож вікно відкривається без запиту на сервер. Нативний dialog сам утримує фокус і закривається клавішею Esc. --}}
<dialog
    wire:ignore
    x-data="dishDialog"
    x-on:dish-open.window="open($event.detail)"
    x-on:click.self="$el.close()"
    aria-labelledby="dish-dialog-title"
    class="dish-dialog m-auto w-[calc(100%-2rem)] max-w-lg rounded-panel bg-surface p-0 text-ink backdrop:bg-ink/60"
>
    {{-- x-for замість x-if: ключ створює вміст заново, і фото попередньої страви не лишається, поки вантажиться нове --}}
    <template x-for="dish in shown" x-bind:key="dish.id">
        <div>
            <template x-if="dish.src">
                <img x-bind:sizes="photoSizes" x-bind:srcset="dish.srcset" x-bind:src="dish.src" x-bind:alt="dish.name" class="aspect-[4/3] w-full bg-muted object-cover" width="960" height="720">
            </template>
            <div class="space-y-5 p-6 sm:p-7">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="font-medium text-brand" x-text="dish.category"></p>
                        <h2 id="dish-dialog-title" class="mt-1 text-[2rem]" x-text="dish.name"></h2>
                    </div>
                    <button type="button" x-on:click="$root.close()" class="-mt-2 -mr-2 inline-flex size-11 shrink-0 cursor-pointer items-center justify-center hover:text-brand">
                        <x-site.icon name="x" />
                        <span class="sr-only">{{ __('site.menu.close') }}</span>
                    </button>
                </div>

                <p x-show="! dish.available"><x-badge>{{ __('site.menu.unavailable') }}</x-badge></p>

                <div x-show="dish.description">
                    <h3 class="font-sans text-base font-semibold tracking-normal">{{ __('site.menu.composition') }}</h3>
                    <p class="mt-1 text-ink-soft" x-text="dish.description"></p>
                </div>

                <div>
                    <h3 class="font-sans text-base font-semibold tracking-normal">{{ __('site.menu.allergens') }}</h3>
                    <p class="mt-1 text-ink-soft" x-text="dish.allergens"></p>
                </div>

                <div class="flex flex-wrap items-baseline gap-x-8 gap-y-2 border-t border-line pt-4">
                    <p x-show="dish.amount" x-text="dish.amount"></p>
                    <p><span class="text-ink-soft">{{ __('site.menu.cook_time') }}:</span> <span x-text="dish.cookTime"></span></p>
                    <p class="ml-auto text-xl font-semibold text-brand" x-text="dish.price"></p>
                </div>

                <div class="flex flex-wrap gap-1.5" x-show="dish.tags.length">
                    <template x-for="tag in dish.tags" x-bind:key="tag">
                        <x-badge tone="outline" x-text="tag"></x-badge>
                    </template>
                </div>
            </div>
        </div>
    </template>
</dialog>
