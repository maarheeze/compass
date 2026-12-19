<?php

declare(strict_types=1);

use GuzzleHttp\Exception\ConnectTimeoutException;
use GuzzleHttp\Exception\NetworkTimeoutException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Response;
use Illuminate\Log\Context\Repository as Context;
use Illuminate\Support\Testing\Fakes\EventFake;
use Maarheeze\Compass\Collector\Events\SiteEndpointChecked;
use Maarheeze\Compass\Collector\SiteEndpoint\ConnectionFailure;
use Maarheeze\Compass\Collector\SiteEndpoint\EndpointPath;
use Maarheeze\Compass\Collector\SiteEndpoint\Jobs\CheckSiteEndpoint;
use Maarheeze\Compass\Collector\SiteEndpoint\SiteEndpointState;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteEndpoint;
use Maarheeze\Compass\Models\SiteEndpointCheck;
use Maarheeze\Compass\Models\SiteReport;

test('handle stores the status code of the endpoint', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();
    $statusCode = fake()->numberBetween(200, 599);
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(null, $statusCode)]);

    $checkSiteEndpoint = new CheckSiteEndpoint($siteEndpoint);
    $this->application()->call([$checkSiteEndpoint, 'handle']);

    $this->assertDatabaseHas(SiteEndpointCheck::class, [
        'site_id' => $siteEndpoint->siteReport->site_id,
        'path' => $siteEndpoint->path,
        'status_code' => $statusCode,
    ]);
});

test('handle makes the endpoint due its frequency after the check', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();
    $this->application()
        ->make(HttpFactory::class)
        ->fake();

    $checkSiteEndpoint = new CheckSiteEndpoint($siteEndpoint);
    $this->application()->call([$checkSiteEndpoint, 'handle']);

    $siteEndpointCheck = SiteEndpointCheck::query()->sole();
    $this->assertDatabaseHas(SiteEndpoint::class, [
        'id' => $siteEndpoint->id,
        'due_at' => $siteEndpointCheck->created_at->addMinutes($siteEndpoint->frequency_minutes),
    ]);
});

test('handle stores the checked url', function (): void {
    $siteEndpoint = SiteEndpoint::factory()
        ->for(SiteReport::factory()->for(Site::factory()->state(['url' => 'https://example.com/'])))
        ->create(['path' => new EndpointPath('/up')]);
    $this->application()
        ->make(HttpFactory::class)
        ->fake();

    $checkSiteEndpoint = new CheckSiteEndpoint($siteEndpoint);
    $this->application()->call([$checkSiteEndpoint, 'handle']);

    $this->assertDatabaseHas(SiteEndpointCheck::class, [
        'site_id' => $siteEndpoint->siteReport->site_id,
        'url' => 'https://example.com/up',
    ]);
});

test('handle does not follow a redirect', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(null, 301, ['Location' => fake()->url()])]);

    $checkSiteEndpoint = new CheckSiteEndpoint($siteEndpoint);
    $this->application()->call([$checkSiteEndpoint, 'handle']);

    $this->assertDatabaseHas(SiteEndpointCheck::class, [
        'site_id' => $siteEndpoint->siteReport->site_id,
        'status_code' => 301,
    ]);
});

test('handle stores no status code for an endpoint that cannot be reached', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::failedConnection()]);

    $checkSiteEndpoint = new CheckSiteEndpoint($siteEndpoint);
    $this->application()->call([$checkSiteEndpoint, 'handle']);

    $this->assertDatabaseHas(SiteEndpointCheck::class, [
        'site_id' => $siteEndpoint->siteReport->site_id,
        'status_code' => null,
    ]);
});

test('handle stores no connection for an endpoint that cannot be reached', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::failedConnection()]);

    $checkSiteEndpoint = new CheckSiteEndpoint($siteEndpoint);
    $this->application()->call([$checkSiteEndpoint, 'handle']);

    $this->assertDatabaseHas(SiteEndpointCheck::class, [
        'site_id' => $siteEndpoint->siteReport->site_id,
        'connection_failure' => ConnectionFailure::NO_CONNECTION,
    ]);
});

test('handle stores a timeout for an endpoint that times out while connecting', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => static function (Request $request): PromiseInterface {
            return Create::rejectionFor(new ConnectTimeoutException(fake()->sentence(), $request->toPsrRequest()));
        },
        ]);

    $checkSiteEndpoint = new CheckSiteEndpoint($siteEndpoint);
    $this->application()->call([$checkSiteEndpoint, 'handle']);

    $this->assertDatabaseHas(SiteEndpointCheck::class, [
        'site_id' => $siteEndpoint->siteReport->site_id,
        'connection_failure' => ConnectionFailure::TIMEOUT,
    ]);
});

test('handle stores a timeout for an endpoint that times out while waiting for the response', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => static function (Request $request): PromiseInterface {
            return Create::rejectionFor(new NetworkTimeoutException(fake()->sentence(), $request->toPsrRequest()));
        },
        ]);

    $checkSiteEndpoint = new CheckSiteEndpoint($siteEndpoint);
    $this->application()->call([$checkSiteEndpoint, 'handle']);

    $this->assertDatabaseHas(SiteEndpointCheck::class, [
        'site_id' => $siteEndpoint->siteReport->site_id,
        'connection_failure' => ConnectionFailure::TIMEOUT,
    ]);
});

test('handle stores no connection failure for an endpoint that responds', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(null, fake()->numberBetween(200, 599))]);

    $checkSiteEndpoint = new CheckSiteEndpoint($siteEndpoint);
    $this->application()->call([$checkSiteEndpoint, 'handle']);

    $this->assertDatabaseHas(SiteEndpointCheck::class, [
        'site_id' => $siteEndpoint->siteReport->site_id,
        'connection_failure' => null,
    ]);
});

test('handle adds the site and path of the endpoint to the log context', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();
    $this->application()
        ->make(HttpFactory::class)
        ->fake();

    $checkSiteEndpoint = new CheckSiteEndpoint($siteEndpoint);
    $this->application()->call([$checkSiteEndpoint, 'handle']);

    $context = $this->application()->make(Context::class);
    expect($context->only(['site', 'path']))
        ->toBe([
            'site' => $siteEndpoint->siteReport->site->name,
            'path' => $siteEndpoint->path->toString(),
        ]);
});

test('handle records a check of an endpoint that responds with a 2xx status code as up', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(null, fake()->numberBetween(200, 299))]);

    $checkSiteEndpoint = new CheckSiteEndpoint($siteEndpoint);
    $this->application()->call([$checkSiteEndpoint, 'handle']);

    $this->assertDatabaseHas(SiteEndpointCheck::class, [
        'site_id' => $siteEndpoint->siteReport->site_id,
        'path' => $siteEndpoint->path,
        'state' => SiteEndpointState::UP,
    ]);
});

test('handle records a check of an endpoint that responds with another status code as down', function (): void {
    $this->setConfiguration('compass.endpoint_down_checks', 1);
    $siteEndpoint = SiteEndpoint::factory()
        ->for(SiteReport::factory()->state(['maintenance_mode' => false]))
        ->create();
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(null, fake()->numberBetween(300, 599))]);

    $checkSiteEndpoint = new CheckSiteEndpoint($siteEndpoint);
    $this->application()->call([$checkSiteEndpoint, 'handle']);

    $this->assertDatabaseHas(SiteEndpointCheck::class, [
        'site_id' => $siteEndpoint->siteReport->site_id,
        'path' => $siteEndpoint->path,
        'state' => SiteEndpointState::DOWN,
    ]);
});

test('handle records a check of an endpoint that responds with service unavailable during maintenance mode as maintenance', function (): void {
    $siteEndpoint = SiteEndpoint::factory()
        ->for(SiteReport::factory()->state(['maintenance_mode' => true]))
        ->create();
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(null, Response::HTTP_SERVICE_UNAVAILABLE)]);

    $checkSiteEndpoint = new CheckSiteEndpoint($siteEndpoint);
    $this->application()->call([$checkSiteEndpoint, 'handle']);

    $this->assertDatabaseHas(SiteEndpointCheck::class, [
        'site_id' => $siteEndpoint->siteReport->site_id,
        'path' => $siteEndpoint->path,
        'state' => SiteEndpointState::MAINTENANCE,
    ]);
});

test('handle records a check of an endpoint that responds with another failed status code during maintenance mode as down', function (): void {
    $this->setConfiguration('compass.endpoint_down_checks', 1);
    $siteEndpoint = SiteEndpoint::factory()
        ->for(SiteReport::factory()->state(['maintenance_mode' => true]))
        ->create();
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(null, Response::HTTP_INTERNAL_SERVER_ERROR)]);

    $checkSiteEndpoint = new CheckSiteEndpoint($siteEndpoint);
    $this->application()->call([$checkSiteEndpoint, 'handle']);

    $this->assertDatabaseHas(SiteEndpointCheck::class, [
        'site_id' => $siteEndpoint->siteReport->site_id,
        'path' => $siteEndpoint->path,
        'state' => SiteEndpointState::DOWN,
    ]);
});

test('handle records a check of an endpoint that cannot be reached as down', function (): void {
    $this->setConfiguration('compass.endpoint_down_checks', 1);
    $siteEndpoint = SiteEndpoint::factory()->create();
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::failedConnection()]);

    $checkSiteEndpoint = new CheckSiteEndpoint($siteEndpoint);
    $this->application()->call([$checkSiteEndpoint, 'handle']);

    $this->assertDatabaseHas(SiteEndpointCheck::class, [
        'site_id' => $siteEndpoint->siteReport->site_id,
        'path' => $siteEndpoint->path,
        'state' => SiteEndpointState::DOWN,
    ]);
});

test('handle records a failed check below the endpoint down checks as down not alerted', function (): void {
    $this->setConfiguration('compass.endpoint_down_checks', fake()->numberBetween(2, 5));
    $siteEndpoint = SiteEndpoint::factory()->create();
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::failedConnection()]);

    $checkSiteEndpoint = new CheckSiteEndpoint($siteEndpoint);
    $this->application()->call([$checkSiteEndpoint, 'handle']);

    $this->assertDatabaseHas(SiteEndpointCheck::class, [
        'site_id' => $siteEndpoint->siteReport->site_id,
        'path' => $siteEndpoint->path,
        'state' => SiteEndpointState::DOWN_NOT_ALERTED,
    ]);
});

test('handle records the failed check that reaches the endpoint down checks as down', function (): void {
    $endpointDownChecks = fake()->numberBetween(2, 5);
    $this->setConfiguration('compass.endpoint_down_checks', $endpointDownChecks);
    $siteEndpoint = SiteEndpoint::factory()->create();
    SiteEndpointCheck::factory()
        ->count($endpointDownChecks - 1)
        ->create([
            'site_id' => $siteEndpoint->siteReport->site_id,
            'path' => $siteEndpoint->path,
            'state' => SiteEndpointState::DOWN_NOT_ALERTED,
        ]);
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::failedConnection()]);

    $checkSiteEndpoint = new CheckSiteEndpoint($siteEndpoint);
    $this->application()->call([$checkSiteEndpoint, 'handle']);

    $this->assertDatabaseHas(SiteEndpointCheck::class, [
        'site_id' => $siteEndpoint->siteReport->site_id,
        'path' => $siteEndpoint->path,
        'state' => SiteEndpointState::DOWN,
    ]);
});

test('handle counts the failures in a row from the latest check that did not fail', function (): void {
    $endpointDownChecks = fake()->numberBetween(2, 5);
    $this->setConfiguration('compass.endpoint_down_checks', $endpointDownChecks);
    $siteEndpoint = SiteEndpoint::factory()->create();
    SiteEndpointCheck::factory()
        ->count($endpointDownChecks - 1)
        ->create([
            'site_id' => $siteEndpoint->siteReport->site_id,
            'path' => $siteEndpoint->path,
            'state' => SiteEndpointState::DOWN,
        ]);
    SiteEndpointCheck::factory()->create([
        'site_id' => $siteEndpoint->siteReport->site_id,
        'path' => $siteEndpoint->path,
        'state' => fake()->randomElement([SiteEndpointState::MAINTENANCE, SiteEndpointState::UP]),
    ]);
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::failedConnection()]);

    $checkSiteEndpoint = new CheckSiteEndpoint($siteEndpoint);
    $this->application()->call([$checkSiteEndpoint, 'handle']);

    $this->assertDatabaseHas(SiteEndpointCheck::class, [
        'site_id' => $siteEndpoint->siteReport->site_id,
        'path' => $siteEndpoint->path,
        'state' => SiteEndpointState::DOWN_NOT_ALERTED,
    ]);
});

test('handle makes the endpoint due its recheck minutes after a failed check below the endpoint down checks', function (): void {
    $this->setConfiguration('compass.endpoint_down_checks', fake()->numberBetween(2, 5));
    $endpointRecheckMinutes = fake()->numberBetween(1, 10);
    $this->setConfiguration('compass.endpoint_recheck_minutes', $endpointRecheckMinutes);
    $siteEndpoint = SiteEndpoint::factory()->create();
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::failedConnection()]);

    $checkSiteEndpoint = new CheckSiteEndpoint($siteEndpoint);
    $this->application()->call([$checkSiteEndpoint, 'handle']);

    $siteEndpointCheck = SiteEndpointCheck::query()->sole();
    $this->assertDatabaseHas(SiteEndpoint::class, [
        'id' => $siteEndpoint->id,
        'due_at' => $siteEndpointCheck->created_at->addMinutes($endpointRecheckMinutes),
    ]);
});

test('handle raises site endpoint checked with the endpoint and the stored check', function (): void {
    $eventFake = new EventFake($this->application()->make(Dispatcher::class));
    $this->application()->instance(Dispatcher::class, $eventFake);
    $siteEndpoint = SiteEndpoint::factory()->create();
    $this->application()
        ->make(HttpFactory::class)
        ->fake();

    $checkSiteEndpoint = new CheckSiteEndpoint($siteEndpoint);
    $this->application()->call([$checkSiteEndpoint, 'handle']);

    $siteEndpointCheck = SiteEndpointCheck::query()
        ->where('site_id', $siteEndpoint->siteReport->site_id)
        ->where('path', $siteEndpoint->path)
        ->sole();
    $eventFake->assertDispatched(SiteEndpointChecked::class, static function (SiteEndpointChecked $siteEndpointChecked) use ($siteEndpoint, $siteEndpointCheck): bool {
        return $siteEndpointChecked->siteEndpoint->is($siteEndpoint)
            && $siteEndpointChecked->siteEndpointCheck->is($siteEndpointCheck);
    });
});

test('lock key is the site endpoint', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();

    $checkSiteEndpoint = new CheckSiteEndpoint($siteEndpoint);
    $lockKey = $checkSiteEndpoint->lockKey();

    expect($lockKey)
        ->toBe($siteEndpoint->id->toString());
});

test('skips subject is false', function (): void {
    $checkSiteEndpoint = new CheckSiteEndpoint(SiteEndpoint::factory()->create());

    $skipsSubject = $checkSiteEndpoint->skipsSubject();

    expect($skipsSubject)
        ->toBeFalse();
});

test('subject is the site endpoint', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();

    $checkSiteEndpoint = new CheckSiteEndpoint($siteEndpoint);
    $subject = $checkSiteEndpoint->subject();

    expect($subject)
        ->toBe($siteEndpoint);
});
