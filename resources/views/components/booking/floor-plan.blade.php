@props([
    'hall',
    // ідентифікатор столика → free | busy | unfit; у режимі preview не потрібні — стан веде Alpine
    'states' => [],
    'selected' => null,
    // pick — вибір у майстрі (tablePicker), preview — план на головній (hallPreview), show — лише показ столика
    'mode' => 'pick',
])

@php
    use App\Enums\TableShape;
    use App\Services\Booking\AvailabilityService;
    use App\Support\FloorPlan;

    $walls = FloorPlan::walls($hall);
    $bottom = $walls['y'] + $walls['height'];
    $role = 'group';

    if ($mode === 'show') {
        $role = 'img';
    }
@endphp

{{-- План залу (частина 1, п. 2.2 і 5.3): столики за координатами з адмінки. Стан передається формою
     (контур без стільців) і текстом для програм читання з екрана, а не лише кольором.
     Обраний столик позначає aria-pressed, тож підсвітка змінюється одразу після натискання, без відповіді сервера. --}}
<svg
    viewBox="{{ $walls['x'] - 10 }} {{ $walls['y'] - 10 }} {{ $walls['width'] + 20 }} {{ $walls['height'] + 72 }}"
    role="{{ $role }}"
    aria-label="{{ __('booking.table.plan', ['hall' => $hall->name]) }}"
    {{ $attributes->class('plan block h-auto w-full') }}
>
    <rect class="wall" x="{{ $walls['x'] }}" y="{{ $walls['y'] }}" width="{{ $walls['width'] }}" height="{{ $walls['height'] }}" />
    @foreach (FloorPlan::windows($walls) as $window)
        <rect class="glass" x="{{ $window['x'] }}" y="{{ $bottom - 6 }}" width="{{ $window['width'] }}" height="12" />
    @endforeach
    <text class="side" x="{{ $walls['x'] + $walls['width'] / 2 }}" y="{{ $bottom + 46 }}">{{ __('booking.table.river') }}</text>

    @foreach ($hall->tables as $table)
        @php
            $state = $states[$table->id] ?? AvailabilityService::STATE_BUSY;
            $isSelected = $selected === $table->id;
            $isFree = $state === AvailabilityService::STATE_FREE || $isSelected;
            $seats = trans_choice('booking.table.seats', $table->seats);
            $label = __('booking.table.aria', ['number' => $table->number, 'seats' => $seats, 'state' => __('booking.table.state.'.$state)]);

            $cx = $table->x + $table->width / 2;
            $cy = $table->y + $table->height / 2;
            $size = 'seats-'.FloorPlan::size($table->seats);
            $delay = 0.1 + $loop->index * 0.05;
        @endphp

        <g
            wire:key="plan-table-{{ $table->id }}"
            transform="rotate({{ $table->rotation }} {{ $cx }} {{ $cy }})"
            style="--delay: {{ $delay }}s"
            @if ($mode === 'show')
                @class(['t', $size, 'picked' => $isSelected, 'off' => ! $isSelected])
            @elseif ($mode === 'preview')
                role="button"
                tabindex="0"
                @class(['t', $size, 'free' => $isFree, 'off' => ! $isFree])
                x-bind:class="{ free: isFree({{ $table->id }}), off: ! isFree({{ $table->id }}) }"
                aria-label="{{ $label }}"
                x-bind:aria-label="tableLabel({{ $table->id }})"
                aria-pressed="{{ json_encode($isSelected) }}"
                x-bind:aria-pressed="picked === {{ $table->id }}"
                x-bind:aria-disabled="! isFree({{ $table->id }})"
                x-bind:tabindex="tabIndex({{ $table->id }})"
                x-on:click="pick({{ $table->id }})"
                x-on:keydown.enter.prevent="pick({{ $table->id }})"
                x-on:keydown.space.prevent="pick({{ $table->id }})"
            @elseif ($isFree)
                role="button"
                tabindex="0"
                @class(['t free', $size])
                aria-label="{{ $label }}"
                aria-pressed="{{ json_encode($isSelected) }}"
                x-bind:aria-pressed="picked === {{ $table->id }}"
                x-on:click="pick({{ $table->id }})"
                x-on:keydown.enter.prevent="pick({{ $table->id }})"
                x-on:keydown.space.prevent="pick({{ $table->id }})"
            @else
                role="button"
                aria-disabled="true"
                aria-label="{{ $label }}"
                @class(['t off cursor-not-allowed', $size])
            @endif
        >
            <path class="chair" d="{{ FloorPlan::chairs($table) }}" />
            @if ($table->shape === TableShape::Round)
                <ellipse class="top" cx="{{ $cx }}" cy="{{ $cy }}" rx="{{ $table->width / 2 }}" ry="{{ $table->height / 2 }}" />
            @else
                <rect class="top" x="{{ $table->x }}" y="{{ $table->y }}" width="{{ $table->width }}" height="{{ $table->height }}" rx="3" />
            @endif

            {{-- Текст не повертається разом зі столиком, щоб лишатися читабельним --}}
            <g transform="rotate({{ -$table->rotation }} {{ $cx }} {{ $cy }})">
                <text x="{{ $cx }}" y="{{ $cy + 7 }}">{{ $table->number }}</text>
                <text class="sub" x="{{ $cx }}" y="{{ $cy + 29 }}">{{ $seats }}</text>
            </g>
        </g>
    @endforeach
</svg>
