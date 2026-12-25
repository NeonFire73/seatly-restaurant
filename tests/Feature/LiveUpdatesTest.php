<?php

use App\Actions\Orders\AddOrderItem;
use App\Actions\Orders\ChangeOrderItemStatus;
use App\Actions\Orders\OpenOrder;
use App\Actions\Orders\RecordOfflinePayment;
use App\Actions\Payments\StartPayment;
use App\Actions\Reservations\CancelReservation;
use App\Actions\Tables\CallWaiter;
use App\Actions\Tables\ResolveWaiterCalls;
use App\Enums\OrderItemStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Events\OrderChanged;
use App\Events\PaymentChanged;
use App\Events\ReservationChanged;
use App\Events\StaffNotified;
use App\Events\WaiterCallChanged;
use App\Filament\Pages\HallBoard;
use App\Filament\Pages\KitchenBoard;
use App\Livewire\TablePage;
use App\Models\DiningTable;
use App\Models\Dish;
use App\Models\Reservation;
use App\Models\User;
use App\Support\Live;
use Illuminate\Broadcasting\Channel;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;

use function Pest\Livewire\livewire;

/*
 * Оновлення в реальному часі (частина 2, п. 7.11): яка подія в який канал іде
 * і хто має право слухати канали персоналу.
 */

beforeEach(function () {
    openRestaurant();
    $this->table = DiningTable::factory()->create(['number' => '7']);
    $this->otherTable = DiningTable::factory()->create(['number' => '8']);
    $this->waiter = User::factory()->waiter()->create();
    $this->dish = Dish::factory()->create(['price' => 15000]);
});

/**
 * @return list<string>
 */
function channelNames(object $event): array
{
    return array_map(fn (Channel $channel) => $channel->name, $event->broadcastOn());
}

/**
 * Вмикає мовлення з вигаданими ключами: підпис авторизації рахується локально, сервер Reverb не потрібен.
 */
function enableBroadcasting(): void
{
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb.key' => 'test-key',
        'broadcasting.connections.reverb.secret' => 'test-secret',
        'broadcasting.connections.reverb.app_id' => 'test-app',
    ]);

    // Канали реєструються на типовому драйвері під час запуску, а він у тестах — null
    require base_path('routes/channels.php');
}

it('зміна замовлення йде персоналу залу й кухні та на сторінку лише свого столика', function () {
    Event::fake([OrderChanged::class]);
    $this->withoutDefer();

    $order = app(OpenOrder::class)->handle($this->table, $this->waiter);
    $item = app(AddOrderItem::class)->handle($order, $this->dish, 2);
    app(ChangeOrderItemStatus::class)->handle($item, OrderItemStatus::Cooking);

    Event::assertDispatched(OrderChanged::class, fn (OrderChanged $event) => $event->orderId === $order->id);

    $channels = channelNames(new OrderChanged($order->id));

    expect($channels)->toBe(['private-staff.hall', 'private-staff.kitchen', Live::tableChannel($this->table)])
        ->and($channels)->not->toContain(Live::tableChannel($this->otherTable))
        ->and((new OrderChanged($order->id))->broadcastWith())->toBe([]);
});

it('кілька змін одного замовлення за запит зливаються в один сигнал', function () {
    $order = app(OpenOrder::class)->handle($this->table, $this->waiter);
    app(AddOrderItem::class)->handle($order, $this->dish);
    app(AddOrderItem::class)->handle($order, $this->dish);

    $deferred = app(DeferredCallbackCollection::class);
    $signals = 0;

    for ($i = 0; $i < count($deferred); $i++) {
        if ($deferred[$i]->name === 'live:order:'.$order->id) {
            $signals++;
        }
    }

    expect($signals)->toBe(1);
});

it('виклик офіціанта й позначка «виконано» дають сигнал залу, але не кухні', function () {
    Event::fake([WaiterCallChanged::class]);
    $this->withoutDefer();

    app(CallWaiter::class)->handle($this->table);
    Event::assertDispatchedTimes(WaiterCallChanged::class, 1);

    app(ResolveWaiterCalls::class)->handle($this->table, $this->waiter);
    Event::assertDispatchedTimes(WaiterCallChanged::class, 2);

    expect(channelNames(new WaiterCallChanged($this->table->id)))
        ->toBe(['private-staff.hall', Live::tableChannel($this->table)]);
});

it('зміна бронювання йде персоналу й на сторінку лише цього бронювання', function () {
    Event::fake([ReservationChanged::class]);
    $this->withoutDefer();

    $reservation = Reservation::factory()->for($this->table, 'table')->at(kyiv('2026-11-17 18:00'))->create();
    $other = Reservation::factory()->for($this->otherTable, 'table')->at(kyiv('2026-11-17 18:00'))->create();

    app(CancelReservation::class)->handle($reservation);

    Event::assertDispatched(ReservationChanged::class, fn (ReservationChanged $event) => $event->reservationId === $reservation->id);

    expect(channelNames(new ReservationChanged($reservation->id)))
        ->toBe(['private-staff.hall', 'private-staff.kitchen', Live::reservationChannel($reservation)])
        ->not->toContain(Live::reservationChannel($other));
});

it('зміна платежу йде керівництву, на сторінку результату й на сторінку столика', function () {
    Event::fake([PaymentChanged::class]);
    $this->withoutDefer();

    $order = app(OpenOrder::class)->handle($this->table, $this->waiter);
    app(AddOrderItem::class)->handle($order, $this->dish);
    $payment = app(StartPayment::class)->handle($order);

    Event::assertDispatched(PaymentChanged::class, fn (PaymentChanged $event) => $event->paymentId === $payment->id);

    expect(channelNames(new PaymentChanged($payment->id)))
        ->toBe(['private-staff.payments', Live::paymentChannel($payment), Live::tableChannel($this->table)]);
});

it('сповіщення в панелі дає сигнал дзвіночку кожного отримувача', function () {
    Event::fake([StaffNotified::class]);
    $this->withoutDefer();

    $manager = User::factory()->manager()->create();

    app(CallWaiter::class)->handle($this->table);

    Event::assertDispatched(StaffNotified::class, fn (StaffNotified $event) => $event->userId === $manager->id);
    Event::assertDispatched(StaffNotified::class, fn (StaffNotified $event) => $event->userId === $this->waiter->id);

    expect(channelNames(new StaffNotified($manager->id)))->toBe(['private-App.Models.User.'.$manager->id]);
});

it('назва гостьового каналу не містить токена й змінюється після перевипуску QR-коду', function () {
    $before = Live::tableChannel($this->table);

    expect($before)->not->toContain($this->table->qr_token)
        ->and($before)->toBe(Live::tableChannel($this->table->fresh()));

    $this->table->regenerateQrToken();

    expect(Live::tableChannel($this->table))->not->toBe($before);
});

it('пускає в канали персоналу лише відповідні ролі', function (UserRole $role, array $allowed) {
    enableBroadcasting();
    $this->actingAs(User::factory()->role($role)->create());

    foreach (['staff.hall', 'staff.kitchen', 'staff.payments'] as $channel) {
        $response = $this->post('/broadcasting/auth', ['socket_id' => '1234.5678', 'channel_name' => 'private-'.$channel]);

        if (in_array($channel, $allowed, true)) {
            $response->assertOk()->assertJsonStructure(['auth']);
        } else {
            $response->assertForbidden();
        }
    }
})->with([
    'власник' => [UserRole::Owner, ['staff.hall', 'staff.kitchen', 'staff.payments']],
    'менеджер' => [UserRole::Manager, ['staff.hall', 'staff.kitchen', 'staff.payments']],
    'офіціант' => [UserRole::Waiter, ['staff.hall']],
    'кухня' => [UserRole::Kitchen, ['staff.kitchen']],
]);

it('не пускає в канали персоналу гостя й вимкненого працівника', function () {
    enableBroadcasting();
    $request = ['socket_id' => '1234.5678', 'channel_name' => 'private-staff.hall'];

    $this->post('/broadcasting/auth', $request)->assertForbidden();

    $this->actingAs(User::factory()->waiter()->create(['is_active' => false]));
    $this->post('/broadcasting/auth', $request)->assertForbidden();
});

it('канал дзвіночка відкритий лише власникові сповіщень', function () {
    enableBroadcasting();
    $other = User::factory()->waiter()->create();
    $this->actingAs($this->waiter);

    $this->post('/broadcasting/auth', ['socket_id' => '1234.5678', 'channel_name' => 'private-App.Models.User.'.$this->waiter->id])
        ->assertOk();
    $this->post('/broadcasting/auth', ['socket_id' => '1234.5678', 'channel_name' => 'private-App.Models.User.'.$other->id])
        ->assertForbidden();
});

it('недоступний сервер мовлення не ламає дію й робить паузу в надсиланні', function () {
    enableBroadcasting();
    // Порт, на якому ніхто не слухає: з'єднання одразу відхиляється
    config(['broadcasting.connections.reverb.options.port' => 1]);
    Log::spy();
    $this->withoutDefer();

    $order = app(OpenOrder::class)->handle($this->table, $this->waiter);
    app(AddOrderItem::class)->handle($order, $this->dish);

    expect($order->fresh()->subtotal)->toBe(15000)
        ->and(Cache::has('live:down'))->toBeTrue();

    // Друга зміна вже не стукає в сервер: попередження в журналі одне
    Log::shouldHaveReceived('warning')->once();
});

it('без мовлення сторінки отримують лише запасне опитування, з мовленням — ще й параметри підключення', function () {
    expect(Live::enabled())->toBeFalse()
        ->and(Live::pageConfig(fallback: 5)['echo'])->toBeNull();

    enableBroadcasting();

    expect(Live::enabled())->toBeTrue()
        ->and(Live::pageConfig(fallback: 5))->toMatchArray(['fallback' => 5])
        ->and(Live::echoOptions())->toMatchArray(['key' => 'test-key', 'wsHost' => '127.0.0.1', 'wsPort' => 8080, 'forceTLS' => false]);
});

it('екрани перечитують дані за сигналом', function () {
    $this->actingAs($this->waiter);
    $order = app(OpenOrder::class)->handle($this->table, $this->waiter);

    $hall = livewire(HallBoard::class)->assertDontSee('кличе офіціанта');
    $page = Livewire::test(TablePage::class, ['token' => $this->table->qr_token])->assertDontSee($this->dish->name);

    app(AddOrderItem::class)->handle($order, $this->dish);
    app(RecordOfflinePayment::class)->handle($order->fresh(), PaymentMethod::Cash, $this->waiter);

    $page->dispatch('live-order')->assertSee($this->dish->name)->assertSee(__('table.bill.paid_in_full'));
    $hall->dispatch('live-call')->assertOk();

    $this->actingAs(User::factory()->role(UserRole::Kitchen)->create());
    livewire(KitchenBoard::class)->dispatch('live-order')->assertSee($this->dish->name);
});
