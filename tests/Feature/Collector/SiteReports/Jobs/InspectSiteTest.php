<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Log\Context\Repository as Context;
use Illuminate\Support\Testing\Fakes\EventFake;
use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Collector\CollectingFailed;
use Maarheeze\Compass\Collector\Events\SiteInspected;
use Maarheeze\Compass\Collector\Events\SiteLogEntryFound;
use Maarheeze\Compass\Collector\SiteReports\Jobs\InspectSite;
use Maarheeze\Compass\Collector\SiteReports\SiteClientSettingsCheck;
use Maarheeze\Compass\Collector\SiteReports\SiteReportStatus;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteClientSettings;
use Maarheeze\Compass\Models\SiteReport;

test('handle stores the report the collector collected', function (): void {
    $site = SiteClientSettings::factory()
        ->create(['check' => SiteClientSettingsCheck::ENABLED])
        ->site;
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response([
            'app_debug' => fake()->boolean(),
            'app_env' => fake()->word(),
            'app_name' => fake()->company(),
            'maintenance_mode' => fake()->boolean(),
            'endpoints' => [],
            'scheduler' => [
                'last_ran_at' => null,
                'tasks' => [],
            ],
            'queue_driver' => fake()->slug(),
        ], 200, ['X-Compass-Client' => fake()->semver()]),
        ]);

    $inspectSite = new InspectSite($site);
    $this->application()->call([$inspectSite, 'handle']);

    $this->assertDatabaseHas(SiteReport::class, [
        'site_id' => $site->id,
        'status' => SiteReportStatus::OK,
    ]);
});

test('handle stores the scheduler grace minutes of the client on the report', function (): void {
    $schedulerGraceMinutes = fake()->numberBetween(1, 60);
    $this->setConfiguration('compass.client.scheduler_grace_minutes', $schedulerGraceMinutes);
    $site = Site::factory()->create();
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(null, 404)]);

    $inspectSite = new InspectSite($site);
    $this->application()->call([$inspectSite, 'handle']);

    $this->assertDatabaseHas(SiteReport::class, [
        'site_id' => $site->id,
        'scheduler_grace_minutes' => $schedulerGraceMinutes,
    ]);
});

test('handle asks the site with its key', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create([
        'check' => SiteClientSettingsCheck::ENABLED,
        'key' => fake()->sha1(),
    ]);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 404)]);

    $inspectSite = new InspectSite($siteClientSettings->site);
    $this->application()->call([$inspectSite, 'handle']);

    $http->assertSent(static function (HttpRequest $request) use ($siteClientSettings): bool {
        return $request->hasHeader('Authorization', sprintf('Bearer %s', $siteClientSettings->key));
    });
});

test('handle fails when the site cannot be reached', function (): void {
    $site = SiteClientSettings::factory()
        ->create(['check' => SiteClientSettingsCheck::ENABLED])
        ->site;
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::failedConnection()]);

    $inspectSite = new InspectSite($site);
    $this->application()->call([$inspectSite, 'handle']);
})->throws(CollectingFailed::class);

test('handle leaves a missing site alone', function (): void {
    $site = Site::factory()->create(['missing_at' => fake()->dateTime()]);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake();

    $inspectSite = new InspectSite($site);
    $this->application()->call([$inspectSite, 'handle']);

    $http->assertNothingSent();
});

test('handle leaves a site with a disabled client check alone', function (): void {
    $site = Site::factory()
        ->deployed()
        ->create();
    SiteClientSettings::factory()
        ->for($site)
        ->create(['check' => SiteClientSettingsCheck::DISABLED]);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake();

    $inspectSite = new InspectSite($site);
    $this->application()->call([$inspectSite, 'handle']);

    $http->assertNothingSent();
});

test('handle adds the site to the log context', function (): void {
    $site = Site::factory()->create();
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(null, 404)]);

    $inspectSite = new InspectSite($site);
    $this->application()->call([$inspectSite, 'handle']);

    $context = $this->application()->make(Context::class);
    expect($context->get('site'))
        ->toBe($site->name);
});

test('handle raises site inspected with the report of the site', function (): void {
    $eventFake = new EventFake($this->application()->make(Dispatcher::class));
    $this->application()->instance(Dispatcher::class, $eventFake);
    $site = Site::factory()->create();
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response(null, 404)]);

    $inspectSite = new InspectSite($site);
    $this->application()->call([$inspectSite, 'handle']);

    $eventFake->assertDispatched(SiteInspected::class, static function (SiteInspected $siteInspected) use ($site): bool {
        return $siteInspected->siteReport->site_id->equals($site->id);
    });
});

test('handle raises site log entry found for a level with a new moment', function (): void {
    $eventFake = new EventFake($this->application()->make(Dispatcher::class));
    $this->application()->instance(Dispatcher::class, $eventFake);
    $storedLastLoggedAt = CarbonImmutable::instance(fake()->dateTime())->startOfSecond();
    $site = SiteClientSettings::factory()
        ->create(['check' => SiteClientSettingsCheck::ENABLED])
        ->site;
    SiteReport::factory()
        ->for($site)
        ->create(['warning_last_logged_at' => $storedLastLoggedAt]);
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response([
            'last_logged_at' => [
                'critical' => null,
                'notice' => null,
                'warning' => $storedLastLoggedAt->addMinute()->toIso8601String(),
            ],
        ], 200, ['X-Compass-Client' => fake()->semver()]),
        ]);

    $inspectSite = new InspectSite($site);
    $this->application()->call([$inspectSite, 'handle']);

    $eventFake->assertDispatched(SiteLogEntryFound::class, static function (SiteLogEntryFound $siteLogEntryFound) use ($site): bool {
        return $siteLogEntryFound->siteReport->site_id->equals($site->id)
            && $siteLogEntryFound->alertLevel === AlertLevel::WARNING;
    });
});

test('handle raises no site log entry found for the stored moment', function (): void {
    $eventFake = new EventFake($this->application()->make(Dispatcher::class));
    $this->application()->instance(Dispatcher::class, $eventFake);
    $storedLastLoggedAt = CarbonImmutable::instance(fake()->dateTime())->startOfSecond();
    $site = SiteClientSettings::factory()
        ->create(['check' => SiteClientSettingsCheck::ENABLED])
        ->site;
    SiteReport::factory()
        ->for($site)
        ->create(['warning_last_logged_at' => $storedLastLoggedAt]);
    $this->application()
        ->make(HttpFactory::class)
        ->fake(['*' => HttpFactory::response([
            'last_logged_at' => [
                'critical' => null,
                'notice' => null,
                'warning' => $storedLastLoggedAt->toIso8601String(),
            ],
        ], 200, ['X-Compass-Client' => fake()->semver()]),
        ]);

    $inspectSite = new InspectSite($site);
    $this->application()->call([$inspectSite, 'handle']);

    $eventFake->assertNotDispatched(SiteLogEntryFound::class);
});

test('lock key is the site', function (): void {
    $site = Site::factory()->create();

    $inspectSite = new InspectSite($site);
    $lockKey = $inspectSite->lockKey();

    expect($lockKey)
        ->toBe($site->id->toString());
});

test('skips subject for a missing site', function (): void {
    $site = Site::factory()->create(['missing_at' => fake()->dateTime()]);

    $inspectSite = new InspectSite($site);
    $skipsSubject = $inspectSite->skipsSubject();

    expect($skipsSubject)
        ->toBeTrue();
});

test('skips subject for a site with a disabled client check', function (): void {
    $site = Site::factory()->create();
    SiteClientSettings::factory()
        ->for($site)
        ->create(['check' => SiteClientSettingsCheck::DISABLED]);

    $inspectSite = new InspectSite($site);
    $skipsSubject = $inspectSite->skipsSubject();

    expect($skipsSubject)
        ->toBeTrue();
});

test('skips subject is false for a collected site', function (): void {
    $site = Site::factory()->create();

    $inspectSite = new InspectSite($site);
    $skipsSubject = $inspectSite->skipsSubject();

    expect($skipsSubject)
        ->toBeFalse();
});

test('subject is the site', function (): void {
    $site = Site::factory()->create();

    $inspectSite = new InspectSite($site);
    $subject = $inspectSite->subject();

    expect($subject)
        ->toBe($site);
});
