<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Treats every request as HTTPS when `APP_URL` uses it, whatever the proxy in front of the application.
 *
 * Behind a reverse proxy that terminates HTTPS and is not in `TRUSTED_PROXIES` (e.g. on shared hosting), the requests
 * reach the application over plain HTTP. The URLs it generates already use HTTPS (see
 * `AppServiceProvider::configureUrlScheme()`), but the URL of the request itself would not: the signed links (password
 * reset, email verification), signed for `https://`, would be checked against `http://` and rejected, and the page
 * opened after the login would be an `http://` one.
 */
class TreatRequestsAsSecure
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isSecure() && str_starts_with((string) config('app.url'), 'https://')) {
            $request->server->set('HTTPS', 'on');
        }

        return $next($request);
    }
}
