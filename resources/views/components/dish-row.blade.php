@props([
    'dish',
])

@php
    use App\Support\Images;
    use App\Support\Money;
    use Illuminate\Support\Str;

    /** @var \App\Models\Dish $dish */
    $available = $dish->is_available;
    $amount = null;

    if ($dish->weight && $dish->unit) {
        $amount = $dish->weight.' '.__('site.units.'.$dish->unit->value);
    }

    $tags = $dish->tags->map(fn ($tag) => __('site.tags.'.$tag->value));
    $facts = $tags->map(fn (string $tag) => mb_strtolower($tag))->prepend($amount)->filter()->implode(', ');
    $allergens = __('site.menu.no_allergens');

    if ($dish->allergens->isNotEmpty()) {
        $allergens = Str::ucfirst($dish->allergens->map(fn ($allergen) => __('site.allergens.'.$allergen->value))->implode(', '));
    }

    $variants = Images::variants($dish->image);

    // Усе, що показують вікно деталей і велике фото розділу: натискання не чекає відповіді сервера
    $details = [
        'id' => $dish->id,
        'name' => $dish->name,
        'category' => $dish->category?->name,
        'description' => $dish->description,
        'allergens' => $allergens,
        'amount' => $amount,
        'cookTime' => __('site.menu.minutes', ['count' => $dish->cook_time_minutes]),
        'price' => Money::format($dish->price),
        'tags' => $tags->values(),
        'available' => $available,
        'src' => end($variants) ?: Images::url($dish->image),
        'srcset' => collect($variants)->map(fn (string $url, int $width) => "{$url} {$width}w")->implode(', '),
    ];
@endphp

{{-- Рядок меню (частина 1, п. 5.2). Увесь рядок натискається й відкриває деталі страви; методи — у dishPhoto (app.js) --}}
<li
    {{ $attributes->class('dish-row group relative flex gap-x-4.5 border-t border-line py-4.5 sm:gap-x-7') }}
    data-reveal
    data-dish="{{ json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
    x-on:pointerenter="show($el)"
    x-on:focusin="show($el)"
>
    <div class="min-w-0 flex-1">
        <h3 class="text-[1.375rem] sm:text-dish">
            {{-- Розтягнута на весь рядок кнопка: зона натискання велика, а в розмітці одна інтерактивна точка --}}
            <button
                type="button"
                x-on:click="open($el.closest('[data-dish]'))"
                aria-haspopup="dialog"
                @class(['cursor-pointer text-left transition-colors duration-200 group-hover:text-brand after:absolute after:inset-0', 'text-[#657376]' => ! $available])
                aria-label="{{ __('site.menu.details') }}: {{ $dish->name }}"
            >{{ $dish->name }}</button>
        </h3>
        @if ($dish->description)
            <p class="mt-1 max-w-[56ch] text-ink-soft">{{ $dish->description }}</p>
        @endif
        @if (! $available)
            <p class="mt-1 text-sm font-semibold text-brand">{{ __('site.menu.unavailable') }}</p>
        @elseif ($facts !== '')
            <p class="mt-1 text-sm text-ink-soft">{{ $facts }}</p>
        @endif
        <p @class(['mt-1.5 font-semibold sm:hidden', 'text-brand' => $available, 'text-[#657376]' => ! $available])>{{ Money::format($dish->price) }}</p>
    </div>

    <p @class(['pt-1 text-[1.0625rem] font-semibold whitespace-nowrap max-sm:hidden', 'text-brand' => $available, 'text-[#657376]' => ! $available])>{{ Money::format($dish->price) }}</p>

    {{-- Поки поруч немає великого фото, у рядка є своє маленьке --}}
    @if ($dish->image)
        <x-picture :path="$dish->image" alt="" sizes="88px" @class(['size-22 shrink-0 rounded-card object-cover lg:hidden', 'opacity-60 grayscale' => ! $available]) width="88" height="88" />
    @endif
</li>
