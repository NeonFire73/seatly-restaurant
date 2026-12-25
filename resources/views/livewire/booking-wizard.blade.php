@php
    use App\Services\Booking\AvailabilityService;
    use App\Support\LocalTime;
    use App\Support\Money;

    $stepLabels = array_map(fn (string $key) => __('booking.steps.'.$key), \App\Livewire\BookingWizard::STEPS);
    $startsAt = $this->startsAt();
    $done = $this->doneReservation;
    $fee = $this->fee();

    // Місяць, який календар показує одразу: з обраною датою, інакше поточний
    $shownMonth = 0;

    foreach ($when['months'] ?? [] as $index => $calendarMonth) {
        if ($date !== null && str_starts_with($date, $calendarMonth['key'])) {
            $shownMonth = $index;
        }
    }

    $tableName = null;

    if ($tableId !== null && $this->table !== null) {
        $tableName = '№ '.$this->table->number.', '.trans_choice('booking.table.seats', $this->table->seats);
    }

@endphp

{{-- Після переходу між кроками сторінка прокручується до початку майстра: кнопка «Далі» внизу, а новий крок починається вгорі --}}
<div
    class="container-site scroll-mt-40"
    @if ($done) data-done @endif
    x-data
    x-init="
        $watch('$wire.step', () => $el.scrollIntoView());
        $watch('$wire.doneToken', () => $el.scrollIntoView());
        // Вибір із головної вже прийнято: з адресою ?table=… оновлення сторінки повертало б гостя на крок 2
        if (location.search.includes('table=')) { history.replaceState(null, '', location.pathname) }
    "
>
    @if ($done)
        {{-- Екран успіху: ліворуч деталі, праворуч заброньований столик на плані --}}
        @php
            $doneHall = $done->table->hall->load(['tables' => fn ($query) => $query->where('is_active', true)->orderBy('id')]);
        @endphp

        <section class="grid items-stretch gap-x-18 gap-y-10 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)]" aria-labelledby="booking-done-title">
            <div class="self-center">
                <h2 id="booking-done-title" class="text-title">{{ __('booking.done.title') }}</h2>
                @if ($done->guest_email !== null)
                    <p class="mt-5 max-w-[40ch] text-lg text-ink-soft">{{ __('booking.done.text', ['email' => $done->guest_email]) }}</p>
                @else
                    <p class="mt-5 max-w-[40ch] text-lg text-ink-soft">{{ __('booking.done.text_no_email') }}</p>
                @endif

                <dl class="mt-8 max-w-md">
                    <x-booking.pass-row :label="__('booking.done.code')" class="tracking-widest">{{ $done->code }}</x-booking.pass-row>
                    <x-booking.pass-row :label="__('booking.summary.date')">{{ LocalTime::dateLabel($done->starts_at) }}</x-booking.pass-row>
                    <x-booking.pass-row :label="__('booking.summary.time')">{{ LocalTime::timeLabel($done->starts_at) }}–{{ LocalTime::timeLabel($done->ends_at) }}</x-booking.pass-row>
                    <x-booking.pass-row :label="__('booking.summary.table')">№{{ $done->table->number }}, {{ $done->table->hall->name }}</x-booking.pass-row>
                    <x-booking.pass-row :label="__('booking.summary.guests')">{{ $done->guests_count }}</x-booking.pass-row>
                </dl>

                <div class="mt-7 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                    <x-button size="lg" :href="locale_route('reservation.calendar', ['token' => $done->token])">{{ __('booking.done.calendar') }}</x-button>
                    <x-button size="lg" variant="secondary" :href="locale_route('reservation.show', ['token' => $done->token])">{{ __('booking.done.manage') }}</x-button>
                </div>
                <x-button variant="text" wire:click="startOver" class="mt-4">{{ __('booking.done.again') }}</x-button>
            </div>

            <div class="flex items-center bg-river p-4 max-sm:-mx-5 sm:rounded-panel sm:p-8">
                <x-booking.floor-plan :hall="$doneHall" :selected="$done->table_id" mode="show" class="mx-auto max-w-[780px]" />
            </div>
        </section>
    @else
        <x-booking.steps :steps="$stepLabels" :current="$step" />

        {{-- Повідомлення майстра (столик зайняли, час утримання минув) оголошується програмам читання з екрана --}}
        <div role="alert" class="mt-6">
            @if ($notice !== '')
                <p class="flex items-start gap-3 rounded-panel bg-muted p-4 font-medium">
                    <x-site.icon name="alert" class="size-5 shrink-0 text-danger" />
                    {{ $notice }}
                </p>
            @endif
        </div>

        {{-- Таймер утримання столика --}}
        @if ($step >= 2)
            {{-- Після вдалого вибору столика сторінка не перемальовується, тож таймер сам стежить за $wire.holdExpiresAt --}}
            <p
                x-data="holdTimer"
                x-show="label !== ''"
                @style(['display: none' => $holdExpiresAt === null])
                class="mt-4 flex items-center gap-2 text-ink-soft"
            >
                <x-site.icon name="clock" class="size-4" />
                <span>{{ __('booking.table.hold') }} <span x-text="label" class="font-semibold tabular-nums text-ink" role="timer"></span></span>
            </p>
        @endif

        <div class="mt-8" wire:key="step-{{ $step }}">
            @if ($step === 1)
                {{-- Крок 1: гості, дата, час. Усе перемикається в браузері без запитів (bookingWhen в app.js): сервер
                     один раз віддає слоти на кожну дату для будь-якої кількості гостей і перевіряє вибір на «Далі».
                     Блок належить браузеру (wire:ignore); свіжі дані сервер передає, змінюючи ключ — тоді блок
                     створюється заново. --}}
                <div
                    class="grid items-start gap-x-12 gap-y-10 lg:grid-cols-[minmax(0,1fr)_340px]"
                    wire:key="when-{{ md5(json_encode($when)) }}"
                    wire:ignore
                    x-data="bookingWhen(@js($when))"
                >
                    <div class="space-y-10">
                        {{-- Про плату гість дізнається одразу, а не наприкінці (частина 1, п. 5.3) --}}
                        @if ($fee > 0)
                            <p class="flex items-start gap-3 rounded-panel bg-muted p-4">
                                <x-site.icon name="alert" class="mt-0.5 size-5 shrink-0" />
                                <span>{{ __('booking.fee.notice', ['amount' => Money::format($fee)]) }}</span>
                            </p>
                        @endif

                        <section aria-labelledby="guests-title">
                            <h2 id="guests-title" class="text-block">{{ __('booking.when.guests') }}</h2>
                            <div role="group" aria-labelledby="guests-title" class="mt-4 grid grid-cols-4 gap-2 sm:grid-cols-[repeat(var(--people),minmax(0,1fr))]" style="--people: {{ min(8, $when['maxGuests']) }}">
                                @for ($count = 1; $count <= $when['maxGuests']; $count++)
                                    <button
                                        type="button"
                                        x-on:click="setGuests({{ $count }})"
                                        x-bind:aria-pressed="guests === {{ $count }}"
                                        aria-pressed="{{ json_encode($guests === $count) }}"
                                        class="min-h-14.5 cursor-pointer rounded-card border border-line font-semibold transition-colors duration-150 hover:border-ink aria-pressed:border-ink aria-pressed:bg-ink aria-pressed:text-surface"
                                    >{{ $count }}</button>
                                @endfor
                            </div>
                            <p class="mt-3 text-ink-soft" x-show="guests >= maxGuests" @style(['display: none' => $guests < $when['maxGuests']])>{{ __('booking.when.big_party', ['count' => $when['maxGuests']]) }}</p>
                        </section>

                        <section aria-labelledby="date-title">
                            <div class="flex items-center justify-between gap-4">
                                <h2 id="date-title" class="text-block">{{ __('booking.when.date') }}</h2>
                                <div class="flex items-center">
                                    <button type="button" x-on:click="monthIndex--" x-bind:disabled="monthIndex <= 0" class="inline-flex size-11 cursor-pointer items-center justify-center hover:text-brand disabled:pointer-events-none disabled:opacity-30">
                                        <x-site.icon name="chevron-left" />
                                        <span class="sr-only">{{ __('booking.when.prev_month') }}</span>
                                    </button>
                                    <p class="min-w-36 text-center font-semibold" aria-live="polite" x-text="months[monthIndex].label">{{ $when['months'][$shownMonth]['label'] }}</p>
                                    <button type="button" x-on:click="monthIndex++" x-bind:disabled="monthIndex >= months.length - 1" class="-mr-3 inline-flex size-11 cursor-pointer items-center justify-center hover:text-brand disabled:pointer-events-none disabled:opacity-30">
                                        <x-site.icon name="chevron-right" />
                                        <span class="sr-only">{{ __('booking.when.next_month') }}</span>
                                    </button>
                                </div>
                            </div>

                            <div class="cell-grid mt-3">
                                <div class="grid grid-cols-7 border-b border-line text-center text-sm text-ink-soft" aria-hidden="true">
                                    @foreach (range(0, 6) as $weekday)
                                        <span class="py-2">{{ LocalTime::now()->startOfWeek()->addDays($weekday)->locale(app()->getLocale())->minDayName }}</span>
                                    @endforeach
                                </div>

                                {{-- Усі місяці до горизонту бронювання вже на сторінці; стрілки лише показують потрібний --}}
                                @foreach ($when['months'] as $index => $calendarMonth)
                                    <div class="grid grid-cols-7" x-show="monthIndex === {{ $index }}" @style(['display: none' => $index !== $shownMonth])>
                                        @foreach ($calendarMonth['days'] as $day)
                                            <button
                                                type="button"
                                                x-on:click="pickDate('{{ $day['date'] }}')"
                                                x-bind:aria-pressed="date === '{{ $day['date'] }}'"
                                                aria-pressed="{{ json_encode($date === $day['date']) }}"
                                                @disabled(! $day['bookable'])
                                                aria-label="{{ $day['label'] }}"
                                                @style(['grid-column-start: '.($calendarMonth['offset'] + 1) => $loop->first])
                                                @class([
                                                    'flex min-h-12 items-center justify-center font-display text-[1.375rem] font-medium transition-colors duration-150 sm:min-h-14.5 sm:text-2xl',
                                                    'enabled:cursor-pointer enabled:hover:bg-muted aria-pressed:bg-ink aria-pressed:text-surface enabled:aria-pressed:hover:bg-ink',
                                                    'disabled:text-ink-soft/45',
                                                    'underline decoration-brand decoration-2 underline-offset-6' => $day['today'],
                                                ])
                                            >{{ $day['day'] }}</button>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        </section>

                        <section aria-labelledby="time-title">
                            <h2 id="time-title" class="text-block">{{ __('booking.when.time') }}</h2>

                            <p class="mt-3 text-ink-soft" x-show="date === null" @style(['display: none' => $date !== null])>{{ __('booking.when.pick_date') }}</p>

                            <div x-show="date !== null" @style(['display: none' => $date === null])>
                                <div class="mt-4 grid grid-cols-4 gap-2 sm:grid-cols-6">
                                    <template x-for="slot in daySlots" x-bind:key="date + slot.time">
                                        <button
                                            type="button"
                                            x-on:click="pickTime(slot.time)"
                                            x-bind:disabled="! slot.free"
                                            x-bind:aria-pressed="time === slot.time"
                                            x-bind:aria-label="slotLabel(slot, @js(__('booking.when.slot_taken')))"
                                            x-text="slot.time"
                                            class="min-h-13 rounded-card border border-line font-semibold tabular-nums transition-colors duration-150 enabled:cursor-pointer enabled:hover:border-ink aria-pressed:border-ink aria-pressed:bg-ink aria-pressed:text-surface disabled:font-normal disabled:text-ink-soft/55 disabled:line-through"
                                        ></button>
                                    </template>
                                </div>
                                <p class="mt-3 text-ink-soft">{{ __('booking.when.duration', ['hours' => $durationLabel]) }}</p>
                            </div>
                        </section>
                    </div>

                    <x-booking.pass :fee="$fee">
                        <x-booking.pass-row :label="__('booking.summary.guests')" x-text="guests">{{ $guests }}</x-booking.pass-row>
                        <x-booking.pass-row :label="__('booking.summary.date')" x-text="dateLabel || '—'">—</x-booking.pass-row>
                        <x-booking.pass-row :label="__('booking.summary.time')" x-text="time || '—'">{{ $time ?? '—' }}</x-booking.pass-row>
                        <x-slot:actions>
                            <x-button size="lg" x-on:click="next()" x-bind:disabled="time === null || sending" :disabled="$time === null">{{ __('booking.pass.to_table') }}</x-button>
                        </x-slot:actions>
                    </x-booking.pass>
                </div>
            @elseif ($step === 2)
                {{-- Крок 2: столик. Зал перемикається в браузері, столик підсвічується одразу після натискання,
                     а утримання за гостем сервер ставить у тлі (tablePicker в app.js). --}}
                @php
                    $currentHall = $this->halls->firstWhere('id', $hallId) ?? $this->halls->first();
                    $currentHallId = $currentHall?->id;
                    $tableNames = [];

                    foreach ($this->halls as $option) {
                        foreach ($option->tables as $table) {
                            $tableNames[$table->id] = '№ '.$table->number.', '.trans_choice('booking.table.seats', $table->seats);
                        }
                    }
                @endphp

                <div class="grid items-start gap-x-12 gap-y-8 lg:grid-cols-[minmax(0,1fr)_340px]" x-data="tablePicker(@js($tableId), @js($currentHallId), @js((object) $tableNames))">
                    <div>
                        <div class="mb-5 flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
                            <h2 class="text-block">{{ __('booking.table.heading') }}</h2>
                            <x-button variant="text" x-on:click="auto()">{{ __('booking.table.auto') }}</x-button>
                        </div>

                        @if ($this->halls->count() > 1)
                            <div role="group" aria-label="{{ __('booking.table.halls') }}" class="mb-5 flex flex-wrap gap-2">
                                @foreach ($this->halls as $option)
                                    <x-chip x-on:click="showHall({{ $option->id }})" x-bind:aria-pressed="hall === {{ $option->id }}" :pressed="$option->id === $currentHallId">{{ $option->name }}</x-chip>
                                @endforeach
                            </div>
                        @endif

                        {{-- Схеми всіх залів уже на сторінці; перемикач лише показує потрібну --}}
                        @foreach ($this->halls as $hall)
                            @php
                                $freeTables = $hall->tables->filter(fn ($table) => ($this->tableStates[$table->id] ?? null) === AvailabilityService::STATE_FREE);
                            @endphp

                            <div wire:key="hall-{{ $hall->id }}" x-show="hall === {{ $hall->id }}" @style(['display: none' => $hall->id !== $currentHallId])>
                                <div class="on-dark bg-river p-4 text-surface max-sm:-mx-5 sm:rounded-panel sm:p-8">
                                    <x-booking.floor-plan :hall="$hall" :states="$this->tableStates" :selected="$tableId" class="mx-auto max-w-[780px]" />
                                    <x-booking.seat-key :tables="$hall->tables" states class="mt-5" />
                                </div>

                                {{-- Запасний список: на малому екрані зручніший за схему --}}
                                <section class="mt-7" aria-labelledby="table-list-title-{{ $hall->id }}">
                                    <h3 id="table-list-title-{{ $hall->id }}" class="font-sans text-base font-semibold tracking-normal">{{ __('booking.table.list') }}</h3>
                                    @if ($freeTables->isEmpty())
                                        <p class="mt-2 text-ink-soft">{{ __('booking.table.none') }}</p>
                                    @else
                                        <div class="mt-3 flex flex-wrap gap-2">
                                            @foreach ($freeTables as $table)
                                                <x-chip wire:key="list-table-{{ $table->id }}" x-on:click="pick({{ $table->id }})" x-bind:aria-pressed="picked === {{ $table->id }}" :pressed="$tableId === $table->id">
                                                    {{ __('booking.table.name', ['number' => $table->number]) }}
                                                    <span class="font-normal opacity-80">{{ trans_choice('booking.table.seats', $table->seats) }}</span>
                                                </x-chip>
                                            @endforeach
                                        </div>
                                    @endif
                                </section>
                            </div>
                        @endforeach
                    </div>

                    <x-booking.pass :fee="$fee">
                        <x-booking.pass-row :label="__('booking.summary.guests')">{{ $guests }}</x-booking.pass-row>
                        <x-booking.pass-row :label="__('booking.summary.date')">{{ LocalTime::dateLabel($startsAt) }}</x-booking.pass-row>
                        <x-booking.pass-row :label="__('booking.summary.time')">{{ $time }}</x-booking.pass-row>
                        <x-booking.pass-row :label="__('booking.summary.table')" aria-live="polite" x-text="tableName || {{ json_encode(__('booking.table.not_picked'), JSON_UNESCAPED_UNICODE | JSON_HEX_QUOT) }}">{{ $tableName ?? __('booking.table.not_picked') }}</x-booking.pass-row>
                        <x-slot:actions>
                            <x-button size="lg" wire:click="enterContacts" x-bind:disabled="picked === null" :disabled="$tableId === null">{{ __('booking.actions.next') }}</x-button>
                            <x-button variant="text" wire:click="back">{{ __('booking.pass.change_when') }}</x-button>
                        </x-slot:actions>
                    </x-booking.pass>
                </div>
            @elseif ($step === 3)
                {{-- Крок 3: контакти --}}
                <div class="grid items-start gap-x-12 gap-y-8 lg:grid-cols-[minmax(0,1fr)_340px]">
                    <form id="booking-contacts" wire:submit="review" class="max-w-xl space-y-6" novalidate>
                        <h2 class="text-block">{{ __('booking.steps.contacts') }}</h2>

                        <x-form.field :label="__('booking.contacts.name')" for="booking-name" error="name">
                            <x-form.input id="booking-name" wire:model="name" error="name" autocomplete="name" maxlength="80" required />
                        </x-form.field>

                        <x-form.field :label="__('booking.contacts.phone')" for="booking-phone" error="phone" :hint="__('booking.contacts.phone_hint')">
                            <div x-data="phoneMask" wire:ignore>
                                <x-form.input id="booking-phone" type="tel" x-model="display" x-on:input="onInput()" error="phone" autocomplete="tel" inputmode="tel" placeholder="+380" required />
                            </div>
                        </x-form.field>

                        <x-form.field :label="__('booking.contacts.email')" for="booking-email" error="email" :hint="__('booking.contacts.email_hint')" optional>
                            <x-form.input id="booking-email" type="email" wire:model="email" error="email" autocomplete="email" maxlength="255" />
                        </x-form.field>

                        <x-form.field :label="__('booking.contacts.comment')" for="booking-comment" error="comment" :hint="__('booking.contacts.comment_hint')" optional>
                            <x-form.input id="booking-comment" multiline wire:model="comment" error="comment" maxlength="500" />
                        </x-form.field>

                        <div class="space-y-1.5">
                            <label class="flex cursor-pointer items-start gap-3">
                                <input type="checkbox" wire:model="consent" aria-describedby="booking-consent-error" class="mt-0.5 size-5 shrink-0 accent-brand">
                                <span class="[&_a]:underline hover:[&_a]:text-brand [&_a]:underline-offset-2">{!! __('booking.contacts.consent', ['offer' => locale_route('offer'), 'privacy' => locale_route('privacy')]) !!}</span>
                            </label>
                            <p id="booking-consent-error" role="alert" class="text-sm font-medium text-danger">{{ $errors->first('consent') }}</p>
                        </div>
                    </form>

                    <x-booking.pass :fee="$fee">
                        <x-booking.pass-row :label="__('booking.summary.guests')">{{ $guests }}</x-booking.pass-row>
                        <x-booking.pass-row :label="__('booking.summary.date')">{{ LocalTime::dateLabel($startsAt) }}</x-booking.pass-row>
                        <x-booking.pass-row :label="__('booking.summary.time')">{{ $time }}</x-booking.pass-row>
                        <x-booking.pass-row :label="__('booking.summary.table')">{{ $tableName }}</x-booking.pass-row>
                        <x-slot:actions>
                            <x-button size="lg" type="submit" form="booking-contacts" wire:loading.attr="disabled">{{ __('booking.actions.next') }}</x-button>
                            <x-button variant="text" wire:click="back">{{ __('booking.actions.back') }}</x-button>
                        </x-slot:actions>
                    </x-booking.pass>
                </div>
            @elseif ($step === 4)
                {{-- Крок 4: попереднє замовлення (необов'язкове) --}}
                @php
                    $preorderAvailable = $this->preorderAvailable();
                @endphp

                <div class="grid items-start gap-x-12 gap-y-8 lg:grid-cols-[minmax(0,1fr)_340px]">
                    <div class="space-y-7">
                    <div>
                        <h2 class="text-block">{{ __('booking.preorder.heading') }}</h2>
                        <p class="mt-2 max-w-[60ch] text-ink-soft">{{ __('booking.preorder.intro') }}</p>
                    </div>

                    @if ($preorderAvailable)
                        <div role="group" aria-label="{{ __('booking.preorder.heading') }}" class="grid gap-3 sm:grid-cols-2">
                            <button
                                type="button"
                                wire:click="choosePreorder(false)"
                                aria-pressed="{{ json_encode(! $wantsPreorder) }}"
                                class="cursor-pointer rounded-panel border border-line p-5 text-left transition-colors hover:border-ink aria-pressed:border-ink aria-pressed:ring-1 aria-pressed:ring-ink"
                            >
                                <span class="block font-semibold">{{ __('booking.preorder.table_only') }}</span>
                                <span class="mt-1 block text-ink-soft">{{ __('booking.preorder.table_only_hint') }}</span>
                            </button>
                            <button
                                type="button"
                                wire:click="choosePreorder(true)"
                                aria-pressed="{{ json_encode($wantsPreorder) }}"
                                class="cursor-pointer rounded-panel border border-line p-5 text-left transition-colors hover:border-ink aria-pressed:border-ink aria-pressed:ring-1 aria-pressed:ring-ink"
                            >
                                <span class="block font-semibold">{{ __('booking.preorder.with_dishes') }}</span>
                                <span class="mt-1 block text-ink-soft">{{ __('booking.preorder.with_dishes_hint', ['time' => $time]) }}</span>
                            </button>
                        </div>

                        @if ($wantsPreorder)
                            <x-booking.preorder-menu :categories="$this->preorderMenu" :cart="$cart" />

                            <p class="text-sm text-ink-soft">{{ __('booking.preorder.terms', ['hours' => $preorderCancelLabel]) }}</p>
                        @endif
                    @else
                        <p class="rounded-panel bg-muted p-5">{{ __('booking.preorder.unavailable', ['hours' => $preorderLeadLabel]) }}</p>
                    @endif

                    </div>

                    <x-booking.pass :fee="$fee" class="max-lg:sticky max-lg:bottom-0 max-lg:-mx-5 max-lg:rounded-none max-lg:border-t max-lg:border-line max-lg:[&_dl>:not(:last-child)]:hidden max-lg:[&_h2]:hidden max-lg:[&_dl]:mb-3 max-lg:px-5 max-lg:py-3">
                        <x-booking.pass-row :label="__('booking.summary.guests')">{{ $guests }}</x-booking.pass-row>
                        <x-booking.pass-row :label="__('booking.summary.date')">{{ LocalTime::dateLabel($startsAt) }}</x-booking.pass-row>
                        <x-booking.pass-row :label="__('booking.summary.time')">{{ $time }}</x-booking.pass-row>
                        <x-booking.pass-row :label="__('booking.summary.table')">{{ $tableName }}</x-booking.pass-row>
                        @if ($wantsPreorder)
                            <x-booking.pass-row :label="trans_choice('booking.preorder.count', $this->cartCount())" aria-live="polite">{{ Money::format($this->cartTotal()) }}</x-booking.pass-row>
                        @endif
                        <x-slot:actions>
                            <x-button size="lg" wire:click="toSummary" wire:loading.attr="disabled">{{ __('booking.actions.next') }}</x-button>
                            <x-button variant="text" wire:click="back">{{ __('booking.actions.back') }}</x-button>
                        </x-slot:actions>
                    </x-booking.pass>
                </div>
            @else
                {{-- Крок 5: підтвердження --}}
                @php
                    $lines = [];

                    if ($wantsPreorder) {
                        $lines = $this->cartLines;
                    }

                    $total = $this->totalToPay();
                @endphp

                <div class="grid items-start gap-x-12 gap-y-8 lg:grid-cols-[minmax(0,1fr)_340px]">
                    <div>
                    <h2 class="text-block">{{ __('booking.summary.heading') }}</h2>

                    <dl class="mt-4 divide-y divide-line border-y border-line">
                        <div class="flex items-center justify-between gap-4 py-4.5">
                            <div>
                                <dt class="text-ink-soft">{{ __('booking.summary.date') }}, {{ mb_strtolower(__('booking.summary.time')) }}</dt>
                                <dd class="mt-0.5 font-semibold">{{ LocalTime::dateLabel($startsAt) }}, {{ $time }} · {{ __('booking.summary.guests') }}: {{ $guests }}</dd>
                            </div>
                            <x-button variant="text" wire:click="goTo(1)">{{ __('booking.actions.change') }}</x-button>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-4.5">
                            <div>
                                <dt class="text-ink-soft">{{ __('booking.summary.table') }}</dt>
                                <dd class="mt-0.5 font-semibold">№{{ $this->table?->number }}, {{ $this->table?->hall->name }}</dd>
                            </div>
                            <x-button variant="text" wire:click="goTo(2)">{{ __('booking.actions.change') }}</x-button>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-4.5">
                            <div class="min-w-0">
                                <dt class="text-ink-soft">{{ __('booking.steps.contacts') }}</dt>
                                <dd class="mt-0.5 font-semibold break-words">{{ collect([$name, $phone, trim($email)])->filter()->implode(', ') }}</dd>
                                @if (trim($comment) !== '')
                                    <dd class="mt-1 text-ink-soft break-words">{{ $comment }}</dd>
                                @endif
                            </div>
                            <x-button variant="text" wire:click="goTo(3)">{{ __('booking.actions.change') }}</x-button>
                        </div>
                        <div class="flex items-start justify-between gap-4 py-4.5">
                            <div class="min-w-0 flex-1">
                                <dt class="text-ink-soft">{{ __('booking.preorder.title') }}</dt>
                                @if ($lines === [])
                                    <dd class="mt-0.5 font-semibold">{{ __('booking.preorder.none') }}</dd>
                                @else
                                    <dd>
                                        <ul class="mt-1 space-y-1">
                                            @foreach ($lines as $line)
                                                <li class="flex justify-between gap-4">
                                                    <span class="min-w-0 break-words font-medium">{{ $line['dish']->name }} × {{ $line['quantity'] }}</span>
                                                    <span class="shrink-0 tabular-nums">{{ Money::format($line['total']) }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </dd>
                                @endif
                            </div>
                            <x-button variant="text" wire:click="goTo(4)">{{ __('booking.actions.change') }}</x-button>
                        </div>
                    </dl>

                    </div>

                    {{-- «Бронювання + Страви = Разом» (частина 1, п. 5.3) --}}
                    <aside class="rounded-panel bg-muted p-5 sm:p-7 lg:sticky lg:top-25" aria-labelledby="pay-title">
                        @if ($total > 0)
                            <h2 id="pay-title" class="mb-4.5 text-block">{{ __('booking.pass.to_pay') }}</h2>
                            <dl class="mb-5">
                                @if ($fee > 0)
                                    <x-booking.pass-row :label="__('booking.fee.label')">{{ Money::format($fee) }}</x-booking.pass-row>
                                @endif
                                @if ($lines !== [])
                                    <x-booking.pass-row :label="__('booking.preorder.dishes')">{{ Money::format($this->cartTotal()) }}</x-booking.pass-row>
                                @endif
                                <div class="flex items-baseline justify-between gap-4 border-t border-ink pt-3">
                                    <dt class="font-semibold">{{ __('booking.summary.total') }}</dt>
                                    <dd class="font-display text-[2rem] leading-tight font-medium whitespace-nowrap">{{ Money::format($total) }}</dd>
                                </div>
                            </dl>

                            <div class="mb-6 space-y-2 text-[0.9375rem] text-ink-soft">
                                <p>{{ __('booking.summary.pay_online', ['minutes' => \App\Services\Booking\BookingSettings::paymentHold()]) }}</p>
                                @if ($fee > 0)
                                    <p>{{ __('booking.fee.terms', ['hours' => $feeRefundLabel]) }}</p>
                                @endif
                                @if ($lines !== [])
                                    <p>{{ __('booking.preorder.terms', ['hours' => $preorderCancelLabel]) }}</p>
                                @endif
                            </div>
                        @else
                            <h2 id="pay-title" class="mb-3 text-block">{{ __('booking.pass.title') }}</h2>
                            <p class="mb-6 text-ink-soft">{{ __('booking.summary.free') }}</p>
                        @endif

                        <div class="flex flex-col gap-1">
                            <x-button size="lg" wire:click="submit" wire:loading.attr="disabled" wire:target="submit">
                                @if ($total > 0)
                                    <span wire:loading.remove wire:target="submit">{{ __('booking.actions.book_and_pay') }}</span>
                                @else
                                    <span wire:loading.remove wire:target="submit">{{ __('booking.actions.book') }}</span>
                                @endif
                                <span wire:loading wire:target="submit">{{ __('booking.actions.booking') }}</span>
                            </x-button>
                            <x-button variant="text" wire:click="back">{{ __('booking.actions.back') }}</x-button>
                        </div>
                    </aside>
                </div>
            @endif
        </div>
    @endif
</div>
