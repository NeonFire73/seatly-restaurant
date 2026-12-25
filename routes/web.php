<?php

use App\Http\Controllers\Admin\QrPrintController;
use App\Http\Controllers\Site\FakePaymentController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\PaymentController;
use App\Http\Controllers\Site\ReservationController;
use App\Http\Controllers\Site\SeoController;
use App\Http\Controllers\Site\TableController;
use App\Http\Controllers\Webhooks\MonobankWebhookController;
use App\Http\Middleware\SetLocale;
use App\Support\Localization;
use Illuminate\Support\Facades\Route;

/*
 * Публічні сторінки реєструються для кожної мови: основна без префікса (`menu`),
 * інші — з префіксом в адресі й назві (`/en/menu`, `en.menu`). Адреси будує locale_route().
 */
$publicRoutes = function (): void {
    Route::get('/', HomeController::class)->name('home');
    Route::view('/menu', 'site.menu')->name('menu');
    Route::view('/booking', 'site.booking')->name('booking');
    Route::get('/booking/{token}', [ReservationController::class, 'show'])->name('reservation.show');
    Route::get('/booking/{token}/calendar.ics', [ReservationController::class, 'calendar'])->name('reservation.calendar');
    Route::get('/t/{token}', TableController::class)->name('table.show');
    Route::get('/pay/{payment}/return', [PaymentController::class, 'result'])->name('payment.return');
    Route::get('/pay/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payment.receipt');
    Route::get('/about', [PageController::class, 'about'])->name('about');
    Route::get('/contacts', [PageController::class, 'contacts'])->name('contacts');
    Route::get('/privacy', [PageController::class, 'text'])->defaults('slug', 'privacy')->name('privacy');
    Route::get('/offer', [PageController::class, 'text'])->defaults('slug', 'offer')->name('offer');
};

foreach (Localization::locales() as $locale) {
    if ($locale === Localization::main()) {
        Route::middleware(SetLocale::class.':'.$locale)->group($publicRoutes);
    } else {
        Route::prefix($locale)->name("{$locale}.")->middleware(SetLocale::class.':'.$locale)->group($publicRoutes);
    }
}

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

// Вебхук платіжного провайдера (частина 2, п. 6.4): без сесії, cookie та CSRF — запит надсилає банк, а не браузер
Route::post('/webhooks/monobank', MonobankWebhookController::class)
    ->withoutMiddleware('web')
    ->middleware('throttle:240,1')
    ->name('webhooks.monobank');

// Підставна платіжна сторінка; відкривається лише з PAYMENT_GATEWAY=fake (частина 2, п. 6.5)
Route::get('/fake-pay/{payment}', [FakePaymentController::class, 'show'])->middleware('throttle:60,1')->name('fake-pay.show');
Route::post('/fake-pay/{payment}', [FakePaymentController::class, 'submit'])->middleware('throttle:20,1')->name('fake-pay.submit');

// Друк табличок із QR-кодами — сторінка поза панеллю Filament; права перевіряє сам контролер
Route::get('/admin/tables/qr-print', QrPrintController::class)->name('admin.tables.qr-print');

if (app()->isLocal()) {
    Route::view('/ui-kit', 'site.ui-kit')->middleware(SetLocale::class.':uk')->name('ui-kit');
}
