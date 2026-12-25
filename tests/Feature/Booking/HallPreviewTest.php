<?php

use App\Enums\ReservationStatus;
use App\Models\ContentBlock;
use App\Models\DiningTable;
use App\Models\Hall;
use App\Models\Reservation;
use App\Services\Booking\HallPreview;
use App\Services\SiteContent;
use Database\Seeders\ContentSeeder;

beforeEach(function () {
    openRestaurant();
    $this->hall = Hall::factory()->create();
    $this->first = DiningTable::factory()->for($this->hall)->create(['number' => '1', 'seats' => 2, 'min_guests' => 1]);
    $this->second = DiningTable::factory()->for($this->hall)->create(['number' => '2', 'seats' => 4, 'min_guests' => 1]);
});

it('показує найближчий вечір і справді вільні столики на кожну годину', function () {
    Reservation::factory()->create([
        'table_id' => $this->first->id,
        'status' => ReservationStatus::Confirmed,
        'starts_at' => kyiv('2026-11-16 19:00')->utc(),
        'ends_at' => kyiv('2026-11-16 21:00')->utc(),
    ]);

    $preview = app(HallPreview::class)->build();

    expect($preview['date'])->toBe('2026-11-16')
        ->and($preview['time'])->toBe('19:00')
        ->and($preview['times'][0])->toBe('18:00')
        // Список, а не масив із пропуском: інакше браузер отримає об'єкт
        ->and($preview['free']['19:00'])->toBe([$this->second->id]);
});

it('переходить на наступний день, коли вечір уже минув', function () {
    $this->travelTo(kyiv('2026-11-16 22:45'));

    expect(app(HallPreview::class)->build()['date'])->toBe('2026-11-17');
});

it('не показує план без залу зі столиками', function () {
    DiningTable::query()->update(['is_active' => false]);

    expect(app(HallPreview::class)->build())->toBeNull();
    $this->get('/')->assertOk()->assertDontSee('class="plan', false);
});

it('ховає план на головній, якщо блок вимкнено в адмінці', function () {
    $this->seed(ContentSeeder::class);
    $this->get('/')->assertSee('Ваш столик біля води');

    ContentBlock::where('key', 'home.hall')->update(['is_visible' => false]);
    SiteContent::flush();

    $this->get('/')->assertDontSee('Ваш столик біля води');
});
