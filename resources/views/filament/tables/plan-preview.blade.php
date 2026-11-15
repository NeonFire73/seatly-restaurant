@php
    use App\Enums\TableShape;
@endphp

{{-- Попередній перегляд схеми залу у формі столика (частина 2, п. 7.5). Стилі тут, а не класами Tailwind:
     тема панелі Filament зібрана заздалегідь і довільних класів не містить. --}}
<div>
    <style>
        .sl-plan { --sl-bg: #f4f4f5; --sl-line: #d4d4d8; --sl-other: #ffffff; --sl-ink: #52525b; --sl-current: #1d4ed8; --sl-on: #ffffff; }
        .dark .sl-plan { --sl-bg: var(--gray-900); --sl-line: var(--gray-600); --sl-other: var(--gray-800); --sl-ink: var(--gray-300); --sl-current: #60a5fa; --sl-on: #0a0a0a; }
        .sl-plan { border: 1px solid var(--sl-line); border-radius: 0.75rem; overflow-x: auto; background: var(--sl-bg); }
        .sl-plan svg { display: block; width: 100%; min-width: 32rem; max-height: 32rem; }
        .sl-plan .sl-other { fill: var(--sl-other); stroke: var(--sl-line); stroke-width: 3; }
        .sl-plan .sl-other-text { fill: var(--sl-ink); }
        .sl-plan .sl-current { fill: var(--sl-current); stroke: var(--sl-current); stroke-width: 3; }
        .sl-plan .sl-current-text { fill: var(--sl-on); }
        .sl-plan-note { margin-top: 0.5rem; font-size: 0.8125rem; color: #b45309; }
        .dark .sl-plan-note { color: #fbbf24; }
        .sl-plan-empty { padding: 1.5rem; font-size: 0.875rem; color: var(--sl-ink); }
    </style>

    @if ($hall === null)
        <div class="sl-plan">
            <p class="sl-plan-empty">Оберіть зал — тут з'явиться його схема.</p>
        </div>
    @else
        @php
            $cx = $current['x'] + $current['width'] / 2;
            $cy = $current['y'] + $current['height'] / 2;
            $outside = $current['x'] + $current['width'] > $hall->plan_width || $current['y'] + $current['height'] > $hall->plan_height;
        @endphp

        <div class="sl-plan">
            <svg viewBox="0 0 {{ $hall->plan_width }} {{ $hall->plan_height }}" role="img" aria-label="Схема залу «{{ $hall->name }}»">
                @foreach ($others as $table)
                    @php
                        $ox = $table->x + $table->width / 2;
                        $oy = $table->y + $table->height / 2;
                    @endphp

                    <g transform="rotate({{ $table->rotation }} {{ $ox }} {{ $oy }})">
                        @if ($table->shape === TableShape::Round)
                            <ellipse class="sl-other" cx="{{ $ox }}" cy="{{ $oy }}" rx="{{ $table->width / 2 }}" ry="{{ $table->height / 2 }}" />
                        @else
                            <rect class="sl-other" x="{{ $table->x }}" y="{{ $table->y }}" width="{{ $table->width }}" height="{{ $table->height }}" rx="14" />
                        @endif
                    </g>
                    <text class="sl-other-text" x="{{ $ox }}" y="{{ $oy + 10 }}" font-size="28" font-weight="600" text-anchor="middle">{{ $table->number }}</text>
                @endforeach

                <g transform="rotate({{ $current['rotation'] }} {{ $cx }} {{ $cy }})">
                    @if ($current['round'])
                        <ellipse class="sl-current" cx="{{ $cx }}" cy="{{ $cy }}" rx="{{ $current['width'] / 2 }}" ry="{{ $current['height'] / 2 }}" />
                    @else
                        <rect class="sl-current" x="{{ $current['x'] }}" y="{{ $current['y'] }}" width="{{ $current['width'] }}" height="{{ $current['height'] }}" rx="14" />
                    @endif
                </g>
                <text class="sl-current-text" x="{{ $cx }}" y="{{ $cy + 10 }}" font-size="28" font-weight="700" text-anchor="middle">{{ $current['number'] }}</text>
            </svg>
        </div>

        @if ($outside)
            <p class="sl-plan-note">Столик виходить за межі схеми залу ({{ $hall->plan_width }} × {{ $hall->plan_height }} px) — гості побачать його обрізаним.</p>
        @endif
    @endif
</div>
