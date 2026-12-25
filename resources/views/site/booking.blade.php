<x-layouts::app seo="booking">
    {{-- На екрані успіху головний заголовок — «Столик заброньовано», тож назва сторінки лишається тільки для читачів з екрана --}}
    <div class="group">
        <div class="container-site pt-10 pb-7 lg:pt-15 group-has-data-done:pb-0">
            <h1 class="text-title group-has-data-done:sr-only">{{ __('booking.title') }}</h1>
        </div>

        <livewire:booking-wizard />
    </div>
</x-layouts::app>
