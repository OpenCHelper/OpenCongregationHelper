<?php

namespace App\Support;

use App\Enums\InstallationCheckStatus;
use App\Models\User;
use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Passport;
use Throwable;

/**
 * Check the configuration of the installation and report what is missing or wrong, without changing anything.
 *
 * Shared by `och:doctor` (in English, for the terminal and the Artisan endpoint) and the first-run setup wizard (in the
 * language of the user). The texts come from `lang/<locale>/installation.php`.
 */
class InstallationChecks
{
    /**
     * @var list<array{key: string, check: string, status: InstallationCheckStatus, details: string}>
     */
    private array $results = [];

    private ?string $locale = null;

    /**
     * The PHP extensions the application always needs, besides the ones its packages require (see
     * `requiredExtensions()`), e.g. those Laravel uses without declaring them.
     */
    public const REQUIRED_EXTENSIONS = ['ctype', 'curl', 'dom', 'fileinfo', 'intl', 'mbstring', 'openssl', 'pdo', 'tokenizer', 'xml'];

    /**
     * Days before its expiry from which the HTTPS certificate is reported.
     */
    public const CERTIFICATE_WARNING_DAYS = 14;

    /**
     * The mailers that deliver no email: `log` writes them to the log file, `array` keeps them in memory. Also used by
     * the setup wizard.
     *
     * @var list<string>
     */
    public const NON_DELIVERING_MAILERS = ['log', 'array'];

    /**
     * The sender `config/mail.php` falls back to when `MAIL_FROM_ADDRESS` is not set.
     */
    public const PLACEHOLDER_SENDER = 'hello@example.com';

    public function __construct(
        private Migrator $migrator,
        private HttpsCertificate $certificate,
        private EnvironmentFile $environmentFile,
    ) {}

    /**
     * Run the checks, in the given language (the one of the application when `null`).
     *
     * @return list<array{key: string, check: string, status: InstallationCheckStatus, details: string}>
     */
    public function run(?string $locale = null): array
    {
        $this->results = [];
        $this->locale = $locale;

        $this->checkServer((string) config('app.url'));
        $this->checkConfiguration();
        $databaseIsReachable = $this->checkDatabase();
        $this->checkFiles();

        if ($databaseIsReachable) {
            $this->checkUsers();
        }

        return $this->results;
    }

    /**
     * Only the checks of the server, which need neither the configuration nor the database: the first step of the setup
     * wizard, before they are set up.
     *
     * @return list<array{key: string, check: string, status: InstallationCheckStatus, details: string}>
     */
    public function requirements(string $url, ?string $locale = null): array
    {
        $this->results = [];
        $this->locale = $locale;

        $this->checkServer($url);
        $this->check('writable_storage', $this->storageIsWritable(), InstallationCheckStatus::Error);
        $this->check('env_file', $this->environmentFile->isWritable(), InstallationCheckStatus::Warning);

        return $this->results;
    }

    /**
     * Whether the requirements of the server have errors, which the installation cannot go on with.
     *
     * @param  list<array{key: string, check: string, status: InstallationCheckStatus, details: string}>  $results
     */
    public static function hasErrors(array $results): bool
    {
        return collect($results)->contains(fn (array $result): bool => $result['status'] === InstallationCheckStatus::Error);
    }

    private function checkServer(string $url): void
    {
        $minimum = self::minimumPhpVersion();
        $this->check('php_version', version_compare(PHP_VERSION, $minimum, '>='), InstallationCheckStatus::Error,
            PHP_VERSION, ['version' => PHP_VERSION, 'minimum' => $minimum]);

        $required = self::requiredExtensions();
        $missing = array_values(array_filter($required, fn (string $extension): bool => ! extension_loaded($extension)));
        $this->check('php_extensions', $missing === [], InstallationCheckStatus::Error, implode(', ', $required),
            failedReplace: ['extensions' => implode(', ', $missing)]);

        $this->checkHttps($url);
        $this->checkProxy();
    }

    /**
     * The reverse proxy in front of the application, whose forwarded headers are ignored until its address is in
     * `TRUSTED_PROXIES`: every visitor would then seem to come from the address of the proxy. Only reported when the
     * request (of the setup wizard, or of the Artisan endpoint running `och:doctor`) comes through one, as nothing
     * tells it from the command line, and not where the hosting already gives the address of the visitor (e.g. on some
     * shared hostings): the last address forwarded is then the one the request comes from. The scheme needs no proxy,
     * as the URLs follow the one of `APP_URL` (see `AppServiceProvider::configureUrlScheme()`).
     */
    private function checkProxy(): void
    {
        $request = request();
        $peer = (string) $request->server('REMOTE_ADDR');
        $forwardedFor = array_map('trim', explode(',', (string) $request->headers->get('X-Forwarded-For')));

        if (! $request->headers->has('X-Forwarded-For') || end($forwardedFor) === $peer) {
            return;
        }

        $request->isFromTrustedProxy()
            ? $this->report('trusted_proxy', InstallationCheckStatus::Ok, $peer)
            : $this->report('trusted_proxy', InstallationCheckStatus::Warning, $this->text('checks.trusted_proxy.failed', ['address' => $peer]));
    }

    /**
     * The HTTPS of the application: browsers install the app and send the push notifications only over HTTPS, with a
     * certificate they trust.
     */
    private function checkHttps(string $url): void
    {
        if (! str_starts_with($url, 'https://')) {
            $this->report('https', InstallationCheckStatus::Warning, $this->text('checks.https.failed'));

            return;
        }

        $host = (string) parse_url($url, PHP_URL_HOST);
        $port = (int) (parse_url($url, PHP_URL_PORT) ?: 443);
        $certificate = $this->certificate->inspect($host, $port);

        if ($certificate['valid'] === null) {
            $this->report('https', InstallationCheckStatus::Warning, $this->text('checks.https.unknown', ['error' => (string) $certificate['error']]));

            return;
        }

        if (! $certificate['valid'] || $certificate['expires_at'] === null) {
            $this->report('https', InstallationCheckStatus::Error, $this->text('checks.https.invalid', ['error' => (string) $certificate['error']]));

            return;
        }

        $expiresAt = $certificate['expires_at'];
        $date = $expiresAt->toDateString();

        $expiresAt->isBefore(now()->addDays(self::CERTIFICATE_WARNING_DAYS))
            ? $this->report('https', InstallationCheckStatus::Warning, $this->text('checks.https.expiring', ['date' => $date]))
            : $this->report('https', InstallationCheckStatus::Ok, $this->text('checks.https.valid', ['date' => $date]));
    }

    /**
     * The PHP extensions the application needs: those required (`ext-*`) by `composer.json` and by the packages
     * installed for production (`vendor/composer/installed.json`), besides `REQUIRED_EXTENSIONS`.
     *
     * @return list<string>
     */
    public static function requiredExtensions(): array
    {
        $composer = json_decode((string) @file_get_contents(base_path('composer.json')), true);
        $installed = json_decode((string) @file_get_contents(base_path('vendor/composer/installed.json')), true);

        $developmentPackages = is_array($installed) ? (array) ($installed['dev-package-names'] ?? []) : [];
        $packages = is_array($installed) ? (array) ($installed['packages'] ?? $installed) : [];

        $requirements = collect([is_array($composer) ? $composer : [], ...$packages])
            ->filter(fn (mixed $package): bool => is_array($package) && ! in_array($package['name'] ?? null, $developmentPackages, true))
            ->flatMap(fn (array $package): array => array_keys((array) ($package['require'] ?? [])));

        return $requirements
            ->filter(fn (string $requirement): bool => str_starts_with($requirement, 'ext-'))
            ->map(fn (string $requirement): string => strtolower(substr($requirement, 4)))
            ->merge(self::REQUIRED_EXTENSIONS)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * The lowest PHP version the application supports, from the requirements of `composer.json`.
     */
    public static function minimumPhpVersion(): string
    {
        $composer = json_decode((string) @file_get_contents(base_path('composer.json')), true);
        $constraint = is_array($composer) ? (string) ($composer['require']['php'] ?? '') : '';

        return preg_match('/(\d+\.\d+(?:\.\d+)?)/', $constraint, $matches) ? $matches[1] : '8.2';
    }

    private function storageIsWritable(): bool
    {
        return is_writable(storage_path('framework')) && is_writable(storage_path('logs')) && is_writable(base_path('bootstrap/cache'));
    }

    private function checkConfiguration(): void
    {
        $isProduction = app()->environment('production');

        $this->check('app_key', filled(config('app.key')), InstallationCheckStatus::Error);

        $url = (string) config('app.url');
        $this->check('app_url', filled($url) && ! str_contains($url, 'localhost'),
            $isProduction ? InstallationCheckStatus::Error : InstallationCheckStatus::Warning, $url);

        $this->check('debug', ! ($isProduction && config('app.debug')), InstallationCheckStatus::Warning);

        $this->report('timezone', InstallationCheckStatus::Ok, (string) config('app.timezone'));

        // Optional: only the installations without a shell run the queue and the scheduler through these endpoints
        $this->report('cron_token', InstallationCheckStatus::Ok, $this->text(
            filled(config('app.artisan_cron_token')) ? 'checks.cron_token.enabled' : 'checks.cron_token.disabled',
        ));

        $this->checkMail($isProduction);

        $this->check('push', WebPush::isConfigured(), InstallationCheckStatus::Warning);

        $this->check('initial_root', filled(config('app.initial_root_user.email')) && filled(config('app.initial_root_user.password')),
            InstallationCheckStatus::Warning);

        // Only opens the setup wizard before the installation: once installed, it is no longer used
        if (Installation::isInstalled()) {
            $this->check('setup_token', blank(config('app.setup.token')), InstallationCheckStatus::Warning);
        }
    }

    /**
     * The mailer and the sender of the emails: in production, the mailers that only write them to the log or keep them
     * in memory (`NON_DELIVERING_MAILERS`) and the placeholder sender of `config/mail.php` are reported too, together.
     */
    private function checkMail(bool $isProduction): void
    {
        $mailer = (string) config('mail.default');
        $sender = (string) config('mail.from.address');

        if (blank($mailer) || blank($sender)) {
            $this->report('mail', InstallationCheckStatus::Warning, $this->text('checks.mail.failed'));

            return;
        }

        $problems = [];

        if ($isProduction && in_array($mailer, self::NON_DELIVERING_MAILERS, true)) {
            $problems[] = $this->text('checks.mail.not_delivered', ['mailer' => $mailer]);
        }

        if ($isProduction && $sender === self::PLACEHOLDER_SENDER) {
            $problems[] = $this->text('checks.mail.placeholder_sender', ['address' => $sender]);
        }

        if ($problems !== []) {
            $this->report('mail', InstallationCheckStatus::Warning, implode('; ', $problems));

            return;
        }

        $this->report('mail', InstallationCheckStatus::Ok, $mailer);
    }

    private function checkDatabase(): bool
    {
        try {
            DB::connection()->getPdo();
        } catch (Throwable $exception) {
            $this->report('database', InstallationCheckStatus::Error, $exception->getMessage());

            return false;
        }

        $this->report('database', InstallationCheckStatus::Ok, (string) DB::connection()->getDatabaseName());

        if (! $this->migrator->repositoryExists()) {
            $this->report('migrations', InstallationCheckStatus::Error, $this->text('checks.migrations.empty'));

            return false;
        }

        $ran = $this->migrator->getRepository()->getRan();
        $pending = collect($this->migrator->getMigrationFiles([database_path('migrations'), ...$this->migrator->paths()]))
            ->keys()
            ->diff($ran)
            ->count();

        $this->check('migrations', $pending === 0, InstallationCheckStatus::Error, failedReplace: ['count' => $pending]);

        return $pending === 0;
    }

    private function checkFiles(): void
    {
        $this->check('storage_link', is_link(public_path('storage')), InstallationCheckStatus::Warning);

        $this->check('passport_keys', file_exists(Passport::keyPath('oauth-private.key')) && file_exists(Passport::keyPath('oauth-public.key')),
            InstallationCheckStatus::Warning);

        $this->check('writable_storage', $this->storageIsWritable(), InstallationCheckStatus::Error);
    }

    private function checkUsers(): void
    {
        $root = User::rootUser();
        $this->check('root_user', $root !== null, InstallationCheckStatus::Error, (string) $root?->email);

        if ($root !== null && ! $root->can_login) {
            $this->report('root_can_login', InstallationCheckStatus::Warning, $this->text('checks.root_can_login.failed'));
        }

        if ($root !== null) {
            $this->check('root_two_factor', $root->hasTwoFactorAuthentication(), InstallationCheckStatus::Warning);
        }

        $superAdmins = Utils::getRoleModel()::query()
            ->where('name', Utils::getSuperAdminName())
            ->first()?->users()->count() ?? 0;

        $this->check('super_admins', $superAdmins > 0, InstallationCheckStatus::Error, (string) $superAdmins);
    }

    /**
     * Report a check: OK (with the `$passedDetails`) when it `$passes`, otherwise the `$failedStatus` (an error or a
     * warning) with what to do about it (`installation.checks.<key>.failed`).
     *
     * @param  array<string, mixed>  $failedReplace
     */
    private function check(string $key, bool $passes, InstallationCheckStatus $failedStatus, string $passedDetails = '', array $failedReplace = []): void
    {
        $passes
            ? $this->report($key, InstallationCheckStatus::Ok, $passedDetails)
            : $this->report($key, $failedStatus, $this->text("checks.{$key}.failed", $failedReplace));
    }

    private function report(string $key, InstallationCheckStatus $status, string $details = ''): void
    {
        $this->results[] = [
            'key' => $key,
            'check' => $this->text("checks.{$key}.label"),
            'status' => $status,
            'details' => $details,
        ];
    }

    /**
     * @param  array<string, mixed>  $replace
     */
    private function text(string $key, array $replace = []): string
    {
        return (string) __("installation.{$key}", $replace, $this->locale);
    }
}
