<?php

use App\Enums\ReservationSource;
use App\Enums\ReservationStatus;
use App\Livewire\BookingWizard;
use App\Mail\ReservationConfirmedMail;
use App\Models\DiningTable;
use App\Models\Hall;
use App\Models\Reservation;
use App\Services\Booking\TableHold;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    openRestaurant();
    Mail::fake();
    $this->hall = Hall::factory()->create(['name' => ['uk' => 'Основний зал', 'en' => 'Main hall']]);
    $this->table = DiningTable::factory()->for($this->hall)->create(['number' => '7', 'seats' => 4, 'min_guests' => 1]);

    // Майстер, доведений до кроку контактів
    $this->atContacts = fn () => Livewire::test(BookingWizard::class)
        ->call('chooseTable', 2, '2026-11-17', '18:00')
        ->call('selectTable', $this->table->id)
        ->call('enterContacts');

    $this->fillContacts = fn ($component) => $component
        ->set('name', 'Оксана Гриценко')
        ->set('phone', '+380 67 123 45 67')
        ->set('email', 'Oksana@Example.com')
        ->set('consent', true);
});

it('відкриває сторінку бронювання обома мовами', function () {
    $this->get('/booking')->assertOk()->assertSee(__('booking.title'))->assertSee(__('booking.when.guests'));
    $this->get('/en/booking')->assertOk()->assertSee('Book a table')->assertSee('Number of guests');
});

it('проводить гостя від дати до екрана успіху', function () {
    $component = ($this->atContacts)()->assertSet('step', 3);

    ($this->fillContacts)($component)
        ->call('review')
        ->assertHasNoErrors()
        ->assertSet('step', 4)
        ->call('toSummary')
        ->assertSet('step', 5)
        ->assertSee('Оксана Гриценко')
        ->assertSee(__('booking.summary.free'))
        ->call('submit')
        ->assertSee(__('booking.done.title'));

    $reservation = Reservation::sole();

    expect($reservation->status)->toBe(ReservationStatus::Confirmed)
        ->and($reservation->source)->toBe(ReservationSource::Site)
        ->and($reservation->table_id)->toBe($this->table->id)
        ->and($reservation->guest_phone)->toBe('+380671234567')
        ->and($reservation->guest_email)->toBe('oksana@example.com')
        ->and($reservation->starts_at->format('Y-m-d H:i'))->toBe('2026-11-17 16:00')
        ->and($reservation->locale)->toBe('uk');

    $component->assertSee($reservation->code);
    Mail::assertQueued(ReservationConfirmedMail::class);

    // Після бронювання утримання столика знято
    expect(app(TableHold::class)->of($component->get('holdOwner')))->toBeNull();
});

it('бронює без e-mail: лист не надсилається, гість бачить пораду зберегти сторінку', function () {
    ($this->fillContacts)(($this->atContacts)())
        ->set('email', '  ')
        ->call('review')
        ->assertHasNoErrors()
        ->call('toSummary')
        ->call('submit')
        ->assertSee(__('booking.done.title'))
        ->assertSee(__('booking.done.text_no_email'));

    expect(Reservation::sole()->guest_email)->toBeNull();
    Mail::assertNothingQueued();
});

it('не пускає далі без дати й часу', function () {
    Livewire::test(BookingWizard::class)
        ->call('chooseTable', 2, null, null)
        ->assertSet('step', 1)
        ->assertSee(__('booking.errors.pick_slot'));
});

it('не приймає дату чи час, яких немає серед доступних', function () {
    Livewire::test(BookingWizard::class)
        ->call('remember', 2, '2026-11-15', null)
        ->assertSet('date', null)
        ->call('remember', 2, 'not-a-date', '18:00')
        ->assertSet('date', null)
        ->assertSet('time', null)
        ->call('remember', 2, '2026-11-17', '03:00')
        ->assertSet('date', '2026-11-17')
        ->assertSet('time', null)
        ->call('chooseTable', 2, '2026-11-17', '18:10')
        ->assertSet('time', null)
        ->assertSet('step', 1)
        ->assertSee(__('booking.errors.pick_slot'));
});

it('обмежує кількість гостей найбільшим столиком', function () {
    Livewire::test(BookingWizard::class)
        ->call('remember', 5, null, null)
        ->assertSet('guests', 4)
        ->call('remember', 3, null, null)
        ->assertSet('guests', 3)
        ->call('remember', 0, null, null)
        ->assertSet('guests', 1);
});

it('віддає кроку 1 слоти на всі дати одразу, щоб вибір не потребував запитів', function () {
    // Столик на чотирьох зайнятий о 18:00; для компанії з п'яти є лише він — тобто нічого
    Reservation::factory()->for($this->table, 'table')->at(kyiv('2026-11-17 18:00'))->create();
    DiningTable::factory()->for($this->hall)->create(['seats' => 2, 'min_guests' => 1]);

    $when = Livewire::test(BookingWizard::class)->viewData('when');
    $slots = collect($when['slots']['2026-11-17'])->mapWithKeys(fn (array $slot) => [$slot[0] => $slot[1]]);

    expect($when['maxGuests'])->toBe(4)
        ->and($when['slots'])->not->toHaveKey('2026-11-15')
        ->and($slots['13:00'])->toBe('1111')
        ->and($slots['18:00'])->toBe('1100')
        ->and(collect($when['months'][0]['days'])->firstWhere('date', '2026-11-17')['bookable'])->toBeTrue()
        ->and(collect($when['months'][0]['days'])->firstWhere('date', '2026-11-15')['bookable'])->toBeFalse();
});

it('знімає обраний час і столик, коли для іншої кількості гостей слот зайнятий', function () {
    Reservation::factory()->for($this->table, 'table')->at(kyiv('2026-11-17 18:00'))->create();
    $small = DiningTable::factory()->for($this->hall)->create(['seats' => 2, 'min_guests' => 1]);

    Livewire::test(BookingWizard::class)
        ->call('chooseTable', 2, '2026-11-17', '18:00')
        ->call('selectTable', $small->id)
        ->assertSet('tableId', $small->id)
        ->call('back')
        // Повернення на крок 1 без змін столик не знімає
        ->call('remember', 2, '2026-11-17', '18:00')
        ->assertSet('tableId', $small->id)
        ->call('remember', 3, '2026-11-17', '18:00')
        ->assertSet('time', null)
        ->assertSet('tableId', null);
});

it('показує зайнятий слот неактивним', function () {
    Reservation::factory()->for($this->table, 'table')->at(kyiv('2026-11-17 18:00'))->create();

    Livewire::test(BookingWizard::class)
        ->call('remember', 2, '2026-11-17', '18:00')
        ->assertSet('time', null)
        ->call('remember', 2, '2026-11-17', '13:00')
        ->assertSet('time', '13:00');
});

it('не дає обрати зайнятий чи замалий столик', function () {
    $small = DiningTable::factory()->for($this->hall)->create(['seats' => 2, 'min_guests' => 1]);
    Reservation::factory()->for($this->table, 'table')->at(kyiv('2026-11-17 18:00'))->create();
    DiningTable::factory()->for($this->hall)->create(['seats' => 6, 'min_guests' => 1]);

    Livewire::test(BookingWizard::class)
        ->call('chooseTable', 3, '2026-11-17', '18:00')
        ->assertSet('step', 2)
        ->call('selectTable', $this->table->id)
        ->assertSet('tableId', null)
        ->call('selectTable', $small->id)
        ->assertSet('tableId', null)
        ->call('enterContacts')
        ->assertSet('step', 2)
        ->assertSee(__('booking.errors.pick_table'));
});

it('обирає столик автоматично — найменший, що підходить', function () {
    $small = DiningTable::factory()->for($this->hall)->create(['seats' => 2, 'min_guests' => 1]);

    Livewire::test(BookingWizard::class)
        ->call('chooseTable', 2, '2026-11-17', '18:00')
        ->call('autoSelect')
        ->assertSet('tableId', $small->id);
});

it('утримує обраний столик, і інший гість бачить його зайнятим', function () {
    $first = ($this->atContacts)();

    expect($first->get('holdExpiresAt'))->toBe(now()->addMinutes(10)->getTimestamp());

    // Другий гість — інший браузер, тобто інша сесія
    session()->flush();

    Livewire::test(BookingWizard::class)
        // Єдиний столик утримується — слот для другого гостя недоступний
        ->call('remember', 2, '2026-11-17', '18:00')
        ->assertSet('time', null);
});

it('повертає до вибору столика, коли час утримання минув', function () {
    $component = ($this->atContacts)();

    $this->travel(11)->minutes();

    $component->call('holdExpired')
        ->assertSet('step', 2)
        ->assertSet('tableId', null)
        ->assertSee(__('booking.table.hold_expired'));
});

it('перевіряє контакти й згоду з умовами', function () {
    ($this->atContacts)()
        ->set('name', 'О')
        ->set('phone', '12345')
        ->set('email', 'not-an-email')
        ->call('review')
        ->assertHasErrors(['name', 'phone', 'email', 'consent'])
        ->assertSet('step', 3)
        ->assertSee(__('booking.contacts.phone_invalid'))
        ->assertSee(__('booking.contacts.consent_required'));
});

it('повертає на крок столика зі збереженими даними, якщо столик встигли зайняти', function () {
    $component = ($this->fillContacts)(($this->atContacts)())->call('review')->call('toSummary')->assertSet('step', 5);

    // Поки гість перевіряв дані, менеджер забронював цей столик телефоном
    Reservation::factory()->for($this->table, 'table')->at(kyiv('2026-11-17 18:00'))->create();

    $component->call('submit')
        ->assertSet('step', 2)
        ->assertSet('tableId', null)
        ->assertSet('name', 'Оксана Гриценко')
        ->assertSee(__('booking.errors.table_taken'));

    expect(Reservation::count())->toBe(1);
});

it('зберігає стан майстра після оновлення сторінки', function () {
    ($this->atContacts)()->set('name', 'Оксана');

    Livewire::test(BookingWizard::class)
        ->assertSet('step', 3)
        ->assertSet('date', '2026-11-17')
        ->assertSet('time', '18:00')
        ->assertSet('tableId', $this->table->id)
        ->assertSet('name', 'Оксана');
});

it('скидає застарілий стан із сесії', function () {
    ($this->atContacts)();

    // Гість повернувся наступного вечора: обраний час уже минув
    $this->travelTo(kyiv('2026-11-17 19:00'));

    Livewire::test(BookingWizard::class)
        ->assertSet('step', 1)
        ->assertSet('time', null)
        ->assertSet('tableId', null);
});

it('обмежує частоту бронювань з однієї адреси', function () {
    foreach (range(0, 4) as $i) {
        DiningTable::factory()->for($this->hall)->create(['seats' => 4, 'min_guests' => 1]);
    }

    $book = function () {
        $component = Livewire::test(BookingWizard::class)
            ->call('chooseTable', 2, '2026-11-17', '18:00')
            ->call('autoSelect')
            ->call('enterContacts');

        return ($this->fillContacts)($component)->call('review')->call('toSummary')->call('submit');
    };

    foreach (range(1, 5) as $i) {
        $book()->call('startOver');
    }

    $book()->assertSee(__('booking.errors.too_many'));

    expect(Reservation::count())->toBe(5);
});

it('бронює англійською й запам\'ятовує мову для листів', function () {
    app()->setLocale('en');
    $component = ($this->atContacts)();
    app()->setLocale('uk');

    ($this->fillContacts)($component)->call('review')->call('toSummary')->call('submit')->assertSee('Your table is booked');

    expect(Reservation::sole()->locale)->toBe('en');
});

it('нормалізує телефон', function (string $input, ?string $expected) {
    expect(BookingWizard::normalizePhone($input))->toBe($expected);
})->with([
    ['+380 67 123 45 67', '+380671234567'],
    ['0671234567', '+380671234567'],
    ['380671234567', '+380671234567'],
    ['+48 601 234 567', null],
    ['067123456', null],
    ['', null],
]);

it('відкриває крок зі столиком, обраним на плані головної', function () {
    $component = Livewire::withQueryParams(['date' => '2026-11-17', 'time' => '18:00', 'table' => $this->table->id])
        ->test(BookingWizard::class)
        ->assertSet('step', 2)
        ->assertSet('date', '2026-11-17')
        ->assertSet('time', '18:00')
        ->assertSet('hallId', $this->hall->id)
        ->assertSet('notice', '');

    expect(app(TableHold::class)->of($component->get('holdOwner'))['table_id'] ?? null)->toBe($this->table->id);
});

it('повертає до вибору часу, якщо час із посилання недоступний', function (string $date, string $time) {
    Livewire::withQueryParams(['date' => $date, 'time' => $time, 'table' => $this->table->id])
        ->test(BookingWizard::class)
        ->assertSet('step', 1)
        ->assertSet('notice', __('booking.errors.slot'));
})->with([
    'минулий день' => ['2026-11-01', '18:00'],
    'не дата' => ['завтра', '18:00'],
    'заклад зачинено' => ['2026-11-17', '03:00'],
]);

it('не зважає на посилання з невідомим столиком', function () {
    Livewire::withQueryParams(['date' => '2026-11-17', 'time' => '18:00', 'table' => 999999])
        ->test(BookingWizard::class)
        ->assertSet('step', 1)
        ->assertSet('notice', '');
});

it('пояснює, що столик із посилання вже зайняли', function () {
    Reservation::factory()->create([
        'table_id' => $this->table->id,
        'status' => ReservationStatus::Confirmed,
        'starts_at' => kyiv('2026-11-17 18:00')->utc(),
        'ends_at' => kyiv('2026-11-17 20:00')->utc(),
    ]);

    $component = Livewire::withQueryParams(['date' => '2026-11-17', 'time' => '18:00', 'table' => $this->table->id])
        ->test(BookingWizard::class);

    expect($component->get('notice'))->not->toBe('')
        ->and(app(TableHold::class)->of($component->get('holdOwner')))->toBeNull();
});
