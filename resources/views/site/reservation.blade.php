{{-- Сторінка бронювання гостя: доступ лише за посиланням із токеном, закрита від індексації (частина 1, п. 5.4) --}}
<x-layouts::app :title="__('booking.page.title', ['code' => $reservation->code])" noindex>
    <div class="container-site max-w-3xl pt-10 pb-8 lg:pt-15">
        <h1 class="text-title">{{ __('booking.page.heading') }}</h1>
    </div>

    <livewire:reservation-page :token="$reservation->token" />
</x-layouts::app>
