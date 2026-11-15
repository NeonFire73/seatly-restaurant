<?php

use App\Livewire\BookingWizard;
use App\Livewire\MenuBrowser;
use App\Models\DiningTable;
use App\Models\Dish;
use App\Models\Hall;
use App\Models\MenuCategory;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

it('додає заголовки безпеки до сторінок сайту й адмінки', function (string $url) {
    $response = $this->get($url);

    $response->assertHeader('X-Content-Type-Options', 'nosniff');
    $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    $response->assertHeader('Permissions-Policy');
    expect($response->headers->get('Content-Security-Policy'))
        ->toContain("frame-ancestors 'self'")
        ->toContain("object-src 'none'");
})->with(['/', '/en/menu', '/admin/login', '/robots.txt']);

it('додає заголовки безпеки й до відповіді вебхука', function () {
    $this->postJson('/webhooks/monobank', [])
        ->assertStatus(403)
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('вмикає HSTS лише на робочому сервері через HTTPS', function () {
    $this->get('https://localhost/')->assertHeaderMissing('Strict-Transport-Security');

    app()->detectEnvironment(fn () => 'production');

    $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
    expect($this->get('https://localhost/')->headers->get('Strict-Transport-Security'))->toContain('max-age=31536000');
});

it('забороняє кешувати й індексувати сторінки, що відкриваються за токеном', function () {
    $table = DiningTable::factory()->for(Hall::factory())->create();

    $response = $this->get('/t/'.$table->qr_token);

    $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    expect($response->headers->get('Cache-Control'))->toContain('no-store');

    $this->get('/menu')->assertHeaderMissing('X-Robots-Tag');
});

it('робить cookie сесії захищеною на робочому сервері', function () {
    // Значення за замовчуванням обчислюється в config/session.php з APP_ENV
    $config = file_get_contents(config_path('session.php'));

    expect($config)->toContain("env('SESSION_SECURE_COOKIE', env('APP_ENV') === 'production' ? true : null)");
    expect(config('session.http_only'))->toBeTrue();
    expect(config('session.same_site'))->toBe('lax');
});

it('вимагає складніший пароль персоналу на робочому сервері', function () {
    $check = fn (string $password) => validator(['p' => $password], ['p' => Password::defaults()])->passes();

    expect($check('password'))->toBeTrue();

    app()->detectEnvironment(fn () => 'production');

    expect($check('password'))->toBeFalse()
        ->and($check('Seatly2026go'))->toBeTrue();
});

it('обмежує кількість утримань столика з однієї адреси', function () {
    openRestaurant();
    $table = DiningTable::factory()->for(Hall::factory())->create(['seats' => 4, 'min_guests' => 1]);

    for ($i = 0; $i < 40; $i++) {
        RateLimiter::hit('booking-hold:127.0.0.1', 600);
    }

    Livewire::test(BookingWizard::class)
        ->call('chooseTable', 2, '2026-11-17', '18:00')
        ->call('selectTable', $table->id)
        ->assertSet('tableId', null)
        ->assertSee(__('booking.errors.too_many'));
});

it('не сприймає % і _ у пошуку меню як шаблони', function () {
    $category = MenuCategory::factory()->create(['is_active' => true]);
    Dish::factory()->for($category, 'category')->create(['name' => ['uk' => 'Борщ', 'en' => 'Borscht']]);

    Livewire::test(MenuBrowser::class)->set('search', '%')->assertDontSee('Борщ');
    Livewire::test(MenuBrowser::class)->set('search', '____')->assertDontSee('Борщ');
    Livewire::test(MenuBrowser::class)->set('search', 'орщ')->assertSee('Борщ');
});

it('не відкриває страву вимкненої категорії за ідентифікатором', function () {
    $hidden = Dish::factory()
        ->for(MenuCategory::factory()->create(['is_active' => false]), 'category')
        ->create(['name' => ['uk' => 'Таємна страва', 'en' => 'Secret dish']]);

    Livewire::test(MenuBrowser::class)->call('showDish', $hidden->id)->assertDontSee('Таємна страва');
});
