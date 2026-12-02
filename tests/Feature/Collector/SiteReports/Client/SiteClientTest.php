<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request as HttpRequest;
use Maarheeze\Compass\Collector\HttpExchangeLogger;
use Maarheeze\Compass\Collector\SiteReports\Client\ClientUnreachable;
use Maarheeze\Compass\Collector\SiteReports\Client\SiteClient;
use Maarheeze\Compass\Console\InspectSitesCommand;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteClientSettings;
use Maarheeze\Compass\Models\SiteReport;
use Maarheeze\Compass\Scheduling\ScheduledCommands;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

test('post requests the path of the client settings of the site', function (): void {
    $siteReport = SiteReport::factory()->create();
    $siteClientSettings = SiteClientSettings::factory()->create([
        'site_id' => $siteReport->site_id,
        'path' => sprintf('/%s', fake()->slug()),
    ]);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake();

    $siteClient = new SiteClient(
        sprintf('/%s', fake()->slug()),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        $this->application()->make(ScheduledCommands::class),
        $this->application()->make(UrlGenerator::class),
    );
    $siteClient->post($siteReport, fake()->sha1());

    $http->assertSent(static function (HttpRequest $request) use ($siteClientSettings, $siteReport): bool {
        return $request->url() === sprintf('%s%s', rtrim($siteReport->site->url, '/'), $siteClientSettings->path);
    });
});

test('post requests the default path for a site without client settings', function (): void {
    $siteReport = SiteReport::factory()->create();
    $path = sprintf('/%s', fake()->slug());
    $http = $this->application()->make(HttpFactory::class);
    $http->fake();

    $siteClient = new SiteClient(
        $path,
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        $this->application()->make(ScheduledCommands::class),
        $this->application()->make(UrlGenerator::class),
    );
    $siteClient->post($siteReport, fake()->sha1());

    $http->assertSent(static function (HttpRequest $request) use ($path, $siteReport): bool {
        return $request->url() === sprintf('%s%s', rtrim($siteReport->site->url, '/'), $path);
    });
});

test('post requests the default path for client settings without a path', function (): void {
    $siteReport = SiteReport::factory()->create();
    SiteClientSettings::factory()->create([
        'site_id' => $siteReport->site_id,
        'path' => null,
    ]);
    $path = sprintf('/%s', fake()->slug());
    $http = $this->application()->make(HttpFactory::class);
    $http->fake();

    $siteClient = new SiteClient(
        $path,
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        $this->application()->make(ScheduledCommands::class),
        $this->application()->make(UrlGenerator::class),
    );
    $siteClient->post($siteReport, fake()->sha1());

    $http->assertSent(static function (HttpRequest $request) use ($path, $siteReport): bool {
        return $request->url() === sprintf('%s%s', rtrim($siteReport->site->url, '/'), $path);
    });
});

test('post joins a site url ending in a slash with one slash', function (): void {
    $host = fake()->domainName();
    $clientPath = fake()->slug();
    $siteReport = SiteReport::factory()
        ->for(Site::factory()->state(['url' => sprintf('https://%s/', $host)]))
        ->create();
    $http = $this->application()->make(HttpFactory::class);
    $http->fake();

    $siteClient = new SiteClient(
        sprintf('/%s', $clientPath),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        $this->application()->make(ScheduledCommands::class),
        $this->application()->make(UrlGenerator::class),
    );
    $siteClient->post($siteReport, fake()->sha1());

    $http->assertSent(static function (HttpRequest $request) use ($clientPath, $host): bool {
        return $request->url() === sprintf('https://%s/%s', $host, $clientPath);
    });
});

test('post sends the key', function (): void {
    $key = fake()->sha1();
    $http = $this->application()->make(HttpFactory::class);
    $http->fake();

    $siteClient = new SiteClient(
        sprintf('/%s', fake()->slug()),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        $this->application()->make(ScheduledCommands::class),
        $this->application()->make(UrlGenerator::class),
    );
    $siteClient->post(SiteReport::factory()->create(), $key);

    $http->assertSent(static function (HttpRequest $request) use ($key): bool {
        return $request->hasHeader('Authorization', sprintf('Bearer %s', $key));
    });
});

test('post throws when the site cannot be reached', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::failedConnection()]);

    $siteClient = new SiteClient(
        sprintf('/%s', fake()->slug()),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        $this->application()->make(ScheduledCommands::class),
        $this->application()->make(UrlGenerator::class),
    );
    $siteClient->post(SiteReport::factory()->create(), fake()->sha1());
})->throws(ClientUnreachable::class);

test('post sends the url of the compass api when the site inspections are scheduled', function (): void {
    $schedule = new Schedule();
    $schedule->command(InspectSitesCommand::SIGNATURE);
    $this->application()->instance(Schedule::class, $schedule);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake();

    $siteClient = new SiteClient(
        sprintf('/%s', fake()->slug()),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        $this->application()->make(ScheduledCommands::class),
        $this->application()->make(UrlGenerator::class),
    );
    $siteClient->post(SiteReport::factory()->create(), fake()->sha1());

    $http->assertSent(static function (HttpRequest $request): bool {
        return $request['compass_api_url'] === route(RouteName::API_CLIENT);
    });
});

test('post sends the url of the compass api as valid until an hour after the next run of the site inspections', function (): void {
    $this->application()->instance(ClockInterface::class, new MockClock(CarbonImmutable::instance(fake()->dateTime())));
    $schedule = new Schedule();
    $schedule
        ->command(InspectSitesCommand::SIGNATURE)
        ->hourly();
    $this->application()->instance(Schedule::class, $schedule);
    $scheduledCommands = $this->application()->make(ScheduledCommands::class);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake();

    $siteClient = new SiteClient(
        sprintf('/%s', fake()->slug()),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        $scheduledCommands,
        $this->application()->make(UrlGenerator::class),
    );
    $siteClient->post(SiteReport::factory()->create(), fake()->sha1());

    $http->assertSent(static function (HttpRequest $request) use ($scheduledCommands): bool {
        $siteReportsNextRunAt = $scheduledCommands
            ->all()
            ->withCommand(InspectSitesCommand::SIGNATURE)
            ?->nextRunAt;

        return $request['compass_api_url_valid_until'] === $siteReportsNextRunAt?->addHour()->toIso8601String();
    });
});

test('post leaves out the compass api when the site inspections are not scheduled', function (): void {
    $this->application()->instance(Schedule::class, new Schedule());
    $http = $this->application()->make(HttpFactory::class);
    $http->fake();

    $siteClient = new SiteClient(
        sprintf('/%s', fake()->slug()),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        $this->application()->make(ScheduledCommands::class),
        $this->application()->make(UrlGenerator::class),
    );
    $siteClient->post(SiteReport::factory()->create(), fake()->sha1());

    $http->assertSent(static function (HttpRequest $request): bool {
        return $request->data() === [];
    });
});
