<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Заголовки безпеки для кожної відповіді: сайту, адмінки, вебхука (частина 2, розділ 9).
 */
class SecurityHeaders
{
    // Повна політика джерел (script-src, style-src) тут не задається: Alpine і Livewire виконують вирази
    // з розмітки, тож довелося б дозволити 'unsafe-eval' і 'unsafe-inline', а така політика нічого не захищає.
    // Лишаються директиви, які працюють без винятків: заборона вбудовування сайту в чужі сторінки,
    // підміни <base>, плагінів і надсилання форм на чужі адреси.
    private const CONTENT_SECURITY_POLICY = "frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'";

    private const PERMISSIONS_POLICY = 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()';

    // Сторінки, що відкриваються за токеном чи ідентифікатором платежу: їх не можна лишати в спільних кешах
    private const PRIVATE_PATHS = ['booking/*', '*/booking/*', 't/*', '*/t/*', 'pay/*', '*/pay/*', 'fake-pay/*', 'admin', 'admin/*'];

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        // Токен бронювання й столика стоїть в адресі: на чужі сайти (мапа, платіжна сторінка) іде лише домен
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', self::PERMISSIONS_POLICY);
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        if (! $headers->has('Content-Security-Policy')) {
            $headers->set('Content-Security-Policy', self::CONTENT_SECURITY_POLICY);
        }

        // HSTS має сенс лише на HTTPS; у розробці він «приклеїв» би HTTPS до localhost
        if ($request->isSecure() && app()->isProduction()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if ($request->is(self::PRIVATE_PATHS)) {
            $headers->set('Cache-Control', 'no-store, private');
            $headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        $headers->remove('X-Powered-By');

        return $response;
    }
}
