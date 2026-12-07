<?php

use App\Http\Middleware\EnsureNotImpersonatingForOAuth;
use App\Http\Middleware\RedirectToSetupWizard;
use App\Http\Middleware\SetSecurityHeaders;
use App\Http\Middleware\TreatRequestsAsSecure;
use App\Jobs\DetectStaleAssignments;
use App\Jobs\RenewPublicationSubscriptions;
use App\Settings\TerritorySettings;
use BladeUI\Icons\Console\CacheCommand;
use BladeUI\Icons\Console\ClearCommand;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Stringable;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        /*
            Behind a reverse proxy that terminates HTTPS (e.g. on shared
            hosting), the requests reach the application over plain HTTP,
            which Laravel recognises as insecure. The proxies listed in
            `TRUSTED_PROXIES` (none by default, see `config/trustedproxy.php`)
            are trusted, so that the visitor's address and scheme are known
            (the requests and the URLs use HTTPS anyway when `APP_URL` does,
            see `TreatRequestsAsSecure` and
            `AppServiceProvider::configureUrlScheme()`).

            Where the address of the proxy is not known, `TRUSTED_PROXIES=*`
            trusts every peer and any client can send these headers: only the
            ones the application needs are honoured.
            - `X-Forwarded-Proto` keeps the HTTPS scheme (GH36); the host
              and port still come from the `Host` header, so no `:80` is
              added to the URLs.
            - `X-Forwarded-For` makes `$request->ip()` the visitor's address
              instead of the proxy's one, which would otherwise put every
              user in the same login throttling bucket. The right-most
              address is used, so an address prepended by the client is
              ignored as long as the proxy appends the one it received the
              request from. When every peer is trusted a client can still
              pick any address: the login is also throttled per email (see
              `App\Filament\Pages\Auth\Login`).
            - `X-Forwarded-Host`, `-Port` and `-Prefix` are NOT trusted:
              they would let a client choose the host of every generated
              URL, including the password reset links sent by email.
        */
        // The OAuth authorization of the AI assistants (Passport, `web` group) cannot be approved while impersonating
        $middleware->web(append: [EnsureNotImpersonatingForOAuth::class]);

        // Until the application is installed, its pages open the setup wizard
        $middleware->web(append: [RedirectToSetupWizard::class]);

        // Anti-framing, MIME sniffing and referrer headers on every response, the API and the health check included
        $middleware->append(SetSecurityHeaders::class);

        // HTTPS requests when `APP_URL` uses it, so that the signed links are valid behind an untrusted proxy
        $middleware->append(TreatRequestsAsSecure::class);

        $middleware->trustProxies(
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO,
        );
    })
    ->withSchedule(function (Schedule $schedule): void {
        /*
            On hostings without cron an external service (e.g. cron-job.org)
            calls the scheduler endpoint (`/api/artisan/schedule/process`),
            which runs only the tasks due in that very minute. The PR previews
            are called every 5 minutes, from 8:00 to 22:55 (Rome time),
            Monday to Friday: every task must be due inside that window, on
            a multiple of 5 minutes (better on the hour, for services that
            call it hourly), in an explicit timezone, or it never runs. The
            day and time of the stale assignments check are chosen on the
            Settings page, in the timezone of the application (`APP_TIMEZONE`,
            UTC on the previews), and are not limited to that window: each
            installation runs the scheduler its own way (cron, a long-running
            process or an external service), and the page reminds the admin
            that the scheduler must be running at that time. The publications
            are renewed every day at 9:00 in the same timezone.
        */
        try {
            $territorySettings = app(TerritorySettings::class);
            $staleCheck = [$territorySettings->stale_check_day, $territorySettings->stale_check_time];
        } catch (QueryException) {
            // Every Artisan command defines the schedule, `migrate` too: before the first one there is no `settings` table
            $staleCheck = [TerritorySettings::defaultValue('stale_check_day'), TerritorySettings::defaultValue('stale_check_time')];
        }

        $schedule->job(new DetectStaleAssignments)
            ->weeklyOn(...$staleCheck)
            ->timezone(config('app.timezone'))
            ->withoutOverlapping()
            ->onOneServer();

        // Every day (not on the 1st of the month only), so that a day missed by the scheduler is caught up
        $schedule->job(new RenewPublicationSubscriptions)
            ->dailyAt('09:00')
            ->timezone(config('app.timezone'))
            ->withoutOverlapping()
            ->onOneServer();
        // ->onFailure(function (Stringable $output) {
        //     // Handle failure
        // })
        // ->onSuccess(function (Stringable $output) {
        //     // Handle success
        // });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->withCommands([
        CacheCommand::class,
        ClearCommand::class,
    ])->create();
