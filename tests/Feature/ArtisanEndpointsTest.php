<?php

use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Foundation\Console\ClosureCommand;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->artisanUrl = rtrim(config('app.url'), '/').'/api/artisan';

    // Preserve any token file already present on the developer machine
    $this->tokenFile = storage_path('framework/.artisan-token');
    $this->originalToken = File::exists($this->tokenFile) ? File::get($this->tokenFile) : null;
    File::delete($this->tokenFile);
});

afterEach(function () {
    File::delete($this->tokenFile);

    if ($this->originalToken !== null) {
        File::put($this->tokenFile, $this->originalToken);
    }
});

test('cron endpoints are disabled when no cron token is configured', function (string $path) {
    config(['app.artisan_cron_token' => null]);

    $this->postJson($this->artisanUrl.$path, [], ['X-Cron-Token' => ''])
        ->assertUnauthorized();
})->with(['/queue/process', '/schedule/process']);

test('cron endpoints reject missing or wrong tokens', function (string $path, array $headers) {
    config(['app.artisan_cron_token' => 'cron-secret']);

    $this->postJson($this->artisanUrl.$path, [], $headers)
        ->assertUnauthorized();
})->with(['/queue/process', '/schedule/process'])->with([
    'missing token' => [[]],
    'wrong token' => [['X-Cron-Token' => 'wrong']],
]);

test('the scheduler endpoint runs with a valid cron token', function () {
    config(['app.artisan_cron_token' => 'cron-secret']);

    $this->postJson($this->artisanUrl.'/schedule/process', [], ['X-Cron-Token' => 'cron-secret'])
        ->assertOk()
        ->assertJson(['success' => true]);
});

test('the queue endpoint reads its parameters from the query string or the body', function () {
    config(['app.artisan_cron_token' => 'cron-secret', 'queue.default' => 'database']);
    $headers = ['X-Cron-Token' => 'cron-secret'];

    // The URL the setup wizard shows, for external cron services that cannot send a body
    $this->postJson($this->artisanUrl.'/queue/process?maxJobs=10&maxTime=25', [], $headers)
        ->assertOk()
        ->assertJson(['success' => true]);
    $this->postJson($this->artisanUrl.'/queue/process', ['maxJobs' => 10, 'maxTime' => 120, 'timeout' => 60, 'tries' => 5], $headers)
        ->assertOk();

    // The documented limits
    $this->postJson($this->artisanUrl.'/queue/process?maxJobs=11', [], $headers)->assertBadRequest();
    $this->postJson($this->artisanUrl.'/queue/process', ['maxTime' => 121], $headers)->assertBadRequest();
    $this->postJson($this->artisanUrl.'/queue/process', ['timeout' => 61], $headers)->assertBadRequest();
    $this->postJson($this->artisanUrl.'/queue/process', ['tries' => 6], $headers)->assertBadRequest();
});

test('jobs processed through the cron endpoints build URLs from the application URL', function () {
    config(['app.artisan_cron_token' => 'cron-secret', 'app.url' => 'https://opencongregationhelper.example.test/']);

    $this->postJson($this->artisanUrl.'/schedule/process', [], ['X-Cron-Token' => 'cron-secret'])
        ->assertOk();

    // Not the host of the request (e.g. links in queued notification emails)
    expect(url('/app/territory-assignments/1'))->toBe('https://opencongregationhelper.example.test/app/territory-assignments/1');
});

test('artisan command endpoints reject requests when the token file is missing', function () {
    $this->getJson($this->artisanUrl.'/list', ['X-Artisan-Token' => 'anything'])
        ->assertUnauthorized();
});

test('artisan command endpoints reject requests when the token file is blank', function () {
    File::put($this->tokenFile, "\n");

    $this->getJson($this->artisanUrl.'/list', ['X-Artisan-Token' => ''])
        ->assertUnauthorized();

    $this->getJson($this->artisanUrl.'/list')
        ->assertUnauthorized();
});

test('artisan command endpoints reject a wrong token', function () {
    File::put($this->tokenFile, 'artisan-secret');

    $this->getJson($this->artisanUrl.'/list', ['X-Artisan-Token' => 'wrong'])
        ->assertUnauthorized();
});

test('artisan command endpoints accept the token stored in the token file', function () {
    File::put($this->tokenFile, "artisan-secret\n");

    $this->getJson($this->artisanUrl.'/list', ['X-Artisan-Token' => 'artisan-secret'])
        ->assertOk()
        ->assertJson(['success' => true]);
});

test('artisan command endpoints cannot be reached without a token, even in the local environment', function () {
    app()->detectEnvironment(fn () => 'local');

    // The header of the token bypass once allowed in the local environment
    $this->getJson($this->artisanUrl.'/list', ['X-Artisan-Token-Bypass' => 'true'])
        ->assertUnauthorized();

    $this->postJson($this->artisanUrl.'/execute/about', [], ['X-Artisan-Token-Bypass' => 'true'])
        ->assertUnauthorized();

    File::put($this->tokenFile, 'artisan-secret');

    $this->getJson($this->artisanUrl.'/list', ['X-Artisan-Token-Bypass' => 'true'])
        ->assertUnauthorized();

    $this->getJson($this->artisanUrl.'/list', ['X-Artisan-Token-Bypass' => 'true', 'X-Artisan-Token' => 'wrong'])
        ->assertUnauthorized();
});

test('the output of a command is returned even when the command replaces the application', function () {
    File::put($this->tokenFile, 'artisan-secret');

    // Like `config:cache` (run by `och:post-deploy`), which boots a fresh application to read the configuration
    app(ConsoleKernel::class)->registerCommand(new ClosureCommand('test:fresh-application', function () {
        /** @var ClosureCommand $this */
        $this->info('Output written before the application was replaced');

        $freshApplication = require base_path('bootstrap/app.php');
        $freshApplication->make(ConsoleKernel::class)->bootstrap();
    }));

    $this->postJson($this->artisanUrl.'/execute/test:fresh-application', [], ['X-Artisan-Token' => 'artisan-secret'])
        ->assertOk()
        ->assertJson(['success' => true, 'returnCode' => 0])
        ->assertJsonPath('output', fn (string $output) => str_contains($output, 'Output written before the application was replaced'));
});

test('artisan command parameters must be a string', function () {
    File::put($this->tokenFile, 'artisan-secret');

    $this->postJson($this->artisanUrl.'/execute/about', ['params' => ['--json']], ['X-Artisan-Token' => 'artisan-secret'])
        ->assertUnprocessable()
        ->assertJson(['success' => false]);
});

test('artisan endpoints are no longer served on the old artisan subdomain', function () {
    File::put($this->tokenFile, 'artisan-secret');
    config(['app.artisan_cron_token' => 'cron-secret']);

    $oldArtisanUrl = 'http://artisan.'.parse_url(config('app.url'), PHP_URL_HOST);

    $this->getJson($oldArtisanUrl.'/api/list', ['X-Artisan-Token' => 'artisan-secret'])
        ->assertNotFound();

    $this->postJson($oldArtisanUrl.'/api/queue/process', [], ['X-Cron-Token' => 'cron-secret'])
        ->assertNotFound();
});
