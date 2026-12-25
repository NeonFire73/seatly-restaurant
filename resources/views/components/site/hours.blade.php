@props([
    // Однакові дні поспіль — одним рядком: «Понеділок – четвер»
    'grouped' => false,
])

@php
    use App\Services\SiteContent;
    use Carbon\CarbonImmutable;
    use Illuminate\Support\Str;

    $monday = CarbonImmutable::now()->startOfWeek()->locale(app()->getLocale());
    $rows = [];

    foreach (SiteContent::workingHours() as $day) {
        $time = __('site.contacts.closed');

        if (! $day->is_closed) {
            $time = substr((string) $day->opens_at, 0, 5).'–'.substr((string) $day->closes_at, 0, 5);
        }

        $name = $monday->addDays($day->weekday - 1)->dayName;
        $last = array_key_last($rows);

        if ($grouped && $last !== null && $rows[$last]['time'] === $time) {
            $rows[$last]['to'] = $name;
        } else {
            $rows[] = ['from' => Str::ucfirst($name), 'to' => null, 'time' => $time, 'today' => now()->dayOfWeekIso === $day->weekday];
        }
    }
@endphp

{{-- Лінії — від кольору тексту: список стоїть і на білому тлі, і на темному --}}
<dl {{ $attributes->class('divide-y divide-current/20 border-t border-current/20') }}>
    @foreach ($rows as $row)
        <div class="flex justify-between gap-4 py-3.5">
            <dt @class(['font-semibold' => ! $grouped && $row['today']])>
                {{ $row['from'] }}@if ($row['to']) – {{ $row['to'] }}@endif
            </dt>
            <dd class="font-semibold">{{ $row['time'] }}</dd>
        </div>
    @endforeach
</dl>
