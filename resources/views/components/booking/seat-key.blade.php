@props([
    // Столики, для яких складається легенда: показуються лише місткості, що справді є в залі
    'tables',
    // Додати позначення обраного й недоступного столика (план у майстрі)
    'states' => false,
])

@php
    use App\Enums\TableShape;
    use App\Support\FloorPlan;

    $kinds = $tables->sortBy('seats')->unique('seats');
@endphp

<ul {{ $attributes->class('flex flex-wrap gap-x-6 gap-y-2 text-[0.9375rem]') }} aria-label="{{ __('booking.table.legend') }}">
    @foreach ($kinds as $table)
        <li class="flex items-center gap-2.5">
            <span @class([
                'seats-'.FloorPlan::size($table->seats),
                'h-4 shrink-0 bg-(--seat)',
                'w-4 rounded-full' => $table->shape === TableShape::Round,
                'w-4' => $table->shape === TableShape::Square,
                'w-7' => $table->shape === TableShape::Rect,
            ])></span>
            {{ trans_choice('booking.table.seats', $table->seats) }}
        </li>
    @endforeach
    @if ($states)
        <li class="flex items-center gap-2.5"><span class="size-4 shrink-0 bg-surface"></span>{{ __('booking.table.state.selected') }}</li>
        <li class="flex items-center gap-2.5"><span class="size-4 shrink-0 border border-white/50"></span>{{ __('booking.table.state.busy') }} / {{ __('booking.table.state.unfit') }}</li>
    @endif
</ul>
