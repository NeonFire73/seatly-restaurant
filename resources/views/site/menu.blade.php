@php
    use App\Support\HeroPlates;
    use App\Support\Money;

    // Остання, а не перша: на головній першою стоїть інша тарілка
    $plate = collect(HeroPlates::all())->last();
@endphp

<x-layouts::app seo="menu" :schema="\App\Support\StructuredData::menu()">
    <div class="relative overflow-x-clip">
        <div class="relative container-site pt-10 pb-7 lg:pt-18">
            @if ($plate)
                {{-- Тарілка виглядає з-за стрічки категорій: та має вищий z-index --}}
                <div class="absolute top-5 -right-20 w-52 sm:right-0 sm:w-64 lg:top-7 lg:right-5 lg:w-92">
                    <div class="table-top [--side:100%]" x-data="heroPlate(1)" x-on:scroll.window.passive="turn()">
                        <img class="herb -top-[4%] -right-[26%] w-[62%] rotate-18" src="{{ asset('images/home/herb-basil.svg') }}" alt="" width="460" height="480" decoding="async">
                        <img class="herb top-[26%] -left-[46%] w-[66%] -scale-x-100 max-sm:hidden" src="{{ asset('images/home/herb-rosemary.svg') }}" alt="" width="520" height="330" decoding="async">
                        <span class="ring"></span>
                        <span class="ring ring-second"></span>
                        <div class="plate" x-ref="plate">
                            <img src="{{ asset('images/home/'.$plate['file'].'.webp') }}" alt="" width="{{ $plate['width'] }}" height="{{ $plate['height'] }}" fetchpriority="high" decoding="async">
                        </div>
                        <a href="#cat-{{ $plate['dish']->category->slug }}" class="group absolute bottom-[3%] -left-[9%] rounded-panel border border-line bg-surface px-5 py-3 max-lg:hidden">
                            <span class="block font-display text-2xl leading-tight font-medium group-hover:text-brand">{{ $plate['dish']->name }}</span>
                            <span class="block font-semibold text-brand">{{ Money::format($plate['dish']->price) }}</span>
                        </a>
                    </div>
                </div>
            @endif

            <div class="rise relative">
                <h1 class="text-hero">{{ __('site.menu.title') }}</h1>
                <p class="mt-4 max-w-[19ch] text-[1.0625rem] text-pretty text-ink-soft sm:max-w-[36ch] sm:text-[1.1875rem] lg:mt-6">{{ __('site.menu.intro') }}</p>
            </div>
        </div>

        <livewire:menu-browser />
    </div>
</x-layouts::app>
