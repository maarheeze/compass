<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request as HttpRequest;
use Maarheeze\Compass\Collector\CollectingFailed;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\HttpExchangeLogger;
use Maarheeze\Compass\Collector\SiteEndpoint\EndpointPath;
use Maarheeze\Compass\Collector\SiteReports\Client\SiteClient;
use Maarheeze\Compass\Collector\SiteReports\Client\SiteReportCollector;
use Maarheeze\Compass\Collector\SiteReports\CollectedLastLoggedAt;
use Maarheeze\Compass\Collector\SiteReports\CollectedScheduledTask;
use Maarheeze\Compass\Collector\SiteReports\CollectedScheduler;
use Maarheeze\Compass\Collector\SiteReports\CollectedSiteEndpoint;
use Maarheeze\Compass\Collector\SiteReports\CollectedSiteReport;
use Maarheeze\Compass\Collector\SiteReports\SiteClientSettingsCheck;
use Maarheeze\Compass\Models\ComposerLock;
use Maarheeze\Compass\Models\ComposerLockPackage;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteClientSettings;
use Maarheeze\Compass\Models\SiteReport;
use Maarheeze\Compass\Scheduling\ScheduledCommands;
use Random\Randomizer;

test('site report holds what the client reported', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create(['check' => SiteClientSettingsCheck::ENABLED]);
    $appDebug = fake()->boolean();
    $appEnv = fake()->word();
    $appName = fake()->company();
    $maintenanceMode = fake()->boolean();
    $path = sprintf('/%s', fake()->slug());
    $frequencyMinutes = fake()->numberBetween(1, 60);
    $queueDriver = fake()->slug();
    $command = sprintf('php artisan %s', fake()->slug());
    $expression = sprintf('%d * * * *', fake()->numberBetween(0, 59));
    $schedulerLastRanAt = CarbonImmutable::instance(fake()->dateTime())->startOfSecond();
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([
        'app_debug' => $appDebug,
        'app_env' => $appEnv,
        'app_name' => $appName,
        'maintenance_mode' => $maintenanceMode,
        'endpoints' => [
            [
                'path' => $path,
                'frequency_minutes' => $frequencyMinutes,
            ],
        ],
        'scheduler' => [
            'last_ran_at' => $schedulerLastRanAt->toIso8601String(),
            'tasks' => [
                [
                    'command' => $command,
                    'expression' => $expression,
                ],
            ],
        ],
        'queue_driver' => $queueDriver,
    ], 200, ['X-Compass-Client' => fake()->semver()]),
    ]);

    $siteReportCollector = new SiteReportCollector(
        $this->application()->make(CollectorLogger::class),
        new Randomizer(),
        new SiteClient(
            sprintf('/%s', fake()->slug()),
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            $this->application()->make(ScheduledCommands::class),
            $this->application()->make(UrlGenerator::class),
        ),
    );
    $collectedSiteReport = $siteReportCollector->siteReport(
        SiteReport::factory()
            ->for($siteClientSettings->site)
            ->create(),
    );

    expect($collectedSiteReport)
        ->toEqual(CollectedSiteReport::ok(
            $appDebug,
            $appEnv,
            $appName,
            [new CollectedSiteEndpoint(new EndpointPath($path), $frequencyMinutes)],
            null,
            $maintenanceMode,
            $queueDriver,
            new CollectedScheduler($schedulerLastRanAt, [new CollectedScheduledTask($command, $expression)]),
        ));
});

test('site report holds the last logged moments the client reported', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create(['check' => SiteClientSettingsCheck::ENABLED]);
    $criticalLastLoggedAt = CarbonImmutable::instance(fake()->dateTime())->startOfSecond();
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([
        'last_logged_at' => [
            'critical' => $criticalLastLoggedAt->toIso8601String(),
            'notice' => null,
            'warning' => null,
        ],
    ], 200, ['X-Compass-Client' => fake()->semver()]),
    ]);

    $siteReportCollector = new SiteReportCollector(
        $this->application()->make(CollectorLogger::class),
        new Randomizer(),
        new SiteClient(
            sprintf('/%s', fake()->slug()),
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            $this->application()->make(ScheduledCommands::class),
            $this->application()->make(UrlGenerator::class),
        ),
    );
    $collectedSiteReport = $siteReportCollector->siteReport(
        SiteReport::factory()
            ->for($siteClientSettings->site)
            ->create(),
    );

    expect($collectedSiteReport->lastLoggedAt)
        ->toEqual(new CollectedLastLoggedAt($criticalLastLoggedAt, null, null));
});

test('site report holds a last logged moment in another time zone as the same moment in utc', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create(['check' => SiteClientSettingsCheck::ENABLED]);
    $criticalLastLoggedAt = CarbonImmutable::instance(fake()->dateTime())
        ->startOfSecond()
        ->setTimezone('Europe/Amsterdam');
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([
        'last_logged_at' => [
            'critical' => $criticalLastLoggedAt->toIso8601String(),
            'notice' => null,
            'warning' => null,
        ],
    ], 200, ['X-Compass-Client' => fake()->semver()]),
    ]);

    $siteReportCollector = new SiteReportCollector(
        $this->application()->make(CollectorLogger::class),
        new Randomizer(),
        new SiteClient(
            sprintf('/%s', fake()->slug()),
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            $this->application()->make(ScheduledCommands::class),
            $this->application()->make(UrlGenerator::class),
        ),
    );
    $collectedSiteReport = $siteReportCollector->siteReport(
        SiteReport::factory()
            ->for($siteClientSettings->site)
            ->create(),
    );

    expect($collectedSiteReport->lastLoggedAt?->critical?->toIso8601String())
        ->toBe($criticalLastLoggedAt->utc()->toIso8601String());
});

test('site report is incorrect when the client reports last logged moments without every level', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create(['check' => SiteClientSettingsCheck::ENABLED]);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([
        'last_logged_at' => [
            'critical' => null,
        ],
    ], 200, ['X-Compass-Client' => fake()->semver()]),
    ]);

    $siteReportCollector = new SiteReportCollector(
        $this->application()->make(CollectorLogger::class),
        new Randomizer(),
        new SiteClient(
            sprintf('/%s', fake()->slug()),
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            $this->application()->make(ScheduledCommands::class),
            $this->application()->make(UrlGenerator::class),
        ),
    );
    $collectedSiteReport = $siteReportCollector->siteReport(
        SiteReport::factory()
            ->for($siteClientSettings->site)
            ->create(),
    );

    expect($collectedSiteReport)
        ->toEqual(CollectedSiteReport::incorrect());
});

test('site report is incorrect when the client reports a scheduler without its tasks', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create(['check' => SiteClientSettingsCheck::ENABLED]);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([
        'scheduler' => [
            'last_ran_at' => null,
        ],
    ], 200, ['X-Compass-Client' => fake()->semver()]),
    ]);

    $siteReportCollector = new SiteReportCollector(
        $this->application()->make(CollectorLogger::class),
        new Randomizer(),
        new SiteClient(
            sprintf('/%s', fake()->slug()),
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            $this->application()->make(ScheduledCommands::class),
            $this->application()->make(UrlGenerator::class),
        ),
    );
    $collectedSiteReport = $siteReportCollector->siteReport(
        SiteReport::factory()
            ->for($siteClientSettings->site)
            ->create(),
    );

    expect($collectedSiteReport)
        ->toEqual(CollectedSiteReport::incorrect());
});

test('site report is unknown when the site answers without the client header', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create(['check' => SiteClientSettingsCheck::ENABLED]);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 404)]);

    $siteReportCollector = new SiteReportCollector(
        $this->application()->make(CollectorLogger::class),
        new Randomizer(),
        new SiteClient(
            sprintf('/%s', fake()->slug()),
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            $this->application()->make(ScheduledCommands::class),
            $this->application()->make(UrlGenerator::class),
        ),
    );
    $collectedSiteReport = $siteReportCollector->siteReport(
        SiteReport::factory()
            ->for($siteClientSettings->site)
            ->create(),
    );

    expect($collectedSiteReport)
        ->toEqual(CollectedSiteReport::unknown());
});

test('site report is unknown without asking the site when it has no deployment', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake();

    $siteReportCollector = new SiteReportCollector(
        $this->application()->make(CollectorLogger::class),
        new Randomizer(),
        new SiteClient(
            sprintf('/%s', fake()->slug()),
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            $this->application()->make(ScheduledCommands::class),
            $this->application()->make(UrlGenerator::class),
        ),
    );
    $collectedSiteReport = $siteReportCollector->siteReport(
        SiteReport::factory()
            ->for(Site::factory())
            ->create(),
    );

    expect($collectedSiteReport)
        ->toEqual(CollectedSiteReport::unknown());
    $http->assertNothingSent();
});

test('site report asks a site without a deployment whose client check is enabled', function (): void {
    $site = Site::factory()->create();
    SiteClientSettings::factory()
        ->for($site)
        ->create(['check' => SiteClientSettingsCheck::ENABLED]);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake();

    $siteReportCollector = new SiteReportCollector(
        $this->application()->make(CollectorLogger::class),
        new Randomizer(),
        new SiteClient(
            sprintf('/%s', fake()->slug()),
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            $this->application()->make(ScheduledCommands::class),
            $this->application()->make(UrlGenerator::class),
        ),
    );
    $siteReportCollector->siteReport(
        SiteReport::factory()
            ->for($site)
            ->create(),
    );

    $http->assertSentCount(1);
});

test('site report is unknown without asking the site when its repository does not lock the client', function (): void {
    $repository = Repository::factory()->create(['source_url' => fake()->url()]);
    $site = Site::factory()
        ->deployed()
        ->create(['repository_url' => $repository->source_url]);
    ComposerLockPackage::factory()
        ->for(ComposerLock::factory()->for($repository))
        ->create();
    $http = $this->application()->make(HttpFactory::class);
    $http->fake();

    $siteReportCollector = new SiteReportCollector(
        $this->application()->make(CollectorLogger::class),
        new Randomizer(),
        new SiteClient(
            sprintf('/%s', fake()->slug()),
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            $this->application()->make(ScheduledCommands::class),
            $this->application()->make(UrlGenerator::class),
        ),
    );
    $collectedSiteReport = $siteReportCollector->siteReport(
        SiteReport::factory()
            ->for($site)
            ->create(),
    );

    expect($collectedSiteReport)
        ->toEqual(CollectedSiteReport::unknown());
    $http->assertNothingSent();
});

test('site report is unknown without asking the site when its repository is not collected', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake();

    $siteReportCollector = new SiteReportCollector(
        $this->application()->make(CollectorLogger::class),
        new Randomizer(),
        new SiteClient(
            sprintf('/%s', fake()->slug()),
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            $this->application()->make(ScheduledCommands::class),
            $this->application()->make(UrlGenerator::class),
        ),
    );
    $collectedSiteReport = $siteReportCollector->siteReport(
        SiteReport::factory()
            ->for(Site::factory()->deployed())
            ->create(),
    );

    expect($collectedSiteReport)
        ->toEqual(CollectedSiteReport::unknown());
    $http->assertNothingSent();
});

test('site report is unknown when the site refuses the request method', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create(['check' => SiteClientSettingsCheck::ENABLED]);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 405)]);

    $siteReportCollector = new SiteReportCollector(
        $this->application()->make(CollectorLogger::class),
        new Randomizer(),
        new SiteClient(
            sprintf('/%s', fake()->slug()),
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            $this->application()->make(ScheduledCommands::class),
            $this->application()->make(UrlGenerator::class),
        ),
    );
    $collectedSiteReport = $siteReportCollector->siteReport(
        SiteReport::factory()
            ->for($siteClientSettings->site)
            ->create(),
    );

    expect($collectedSiteReport)
        ->toEqual(CollectedSiteReport::unknown());
});

test('site report is unauthorised when the client refuses the key', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create(['check' => SiteClientSettingsCheck::ENABLED]);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 401, ['X-Compass-Client' => fake()->semver()])]);

    $siteReportCollector = new SiteReportCollector(
        $this->application()->make(CollectorLogger::class),
        new Randomizer(),
        new SiteClient(
            sprintf('/%s', fake()->slug()),
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            $this->application()->make(ScheduledCommands::class),
            $this->application()->make(UrlGenerator::class),
        ),
    );
    $collectedSiteReport = $siteReportCollector->siteReport(
        SiteReport::factory()
            ->for($siteClientSettings->site)
            ->create(),
    );

    expect($collectedSiteReport)
        ->toEqual(CollectedSiteReport::unauthorised());
});

test('site report throws collecting failed when the site cannot be reached', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create(['check' => SiteClientSettingsCheck::ENABLED]);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::failedConnection()]);

    $siteReportCollector = new SiteReportCollector(
        $this->application()->make(CollectorLogger::class),
        new Randomizer(),
        new SiteClient(
            sprintf('/%s', fake()->slug()),
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            $this->application()->make(ScheduledCommands::class),
            $this->application()->make(UrlGenerator::class),
        ),
    );
    $siteReportCollector->siteReport(
        SiteReport::factory()
            ->for($siteClientSettings->site)
            ->create(),
    );
})->throws(CollectingFailed::class);

test('site report asks the site with its key', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create([
        'check' => SiteClientSettingsCheck::ENABLED,
        'key' => fake()->sha1(),
    ]);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 404)]);

    $siteReportCollector = new SiteReportCollector(
        $this->application()->make(CollectorLogger::class),
        new Randomizer(),
        new SiteClient(
            sprintf('/%s', fake()->slug()),
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            $this->application()->make(ScheduledCommands::class),
            $this->application()->make(UrlGenerator::class),
        ),
    );
    $siteReportCollector->siteReport(SiteReport::factory()->for($siteClientSettings->site)->create());

    $http->assertSent(static function (HttpRequest $request) use ($siteClientSettings): bool {
        return $request->hasHeader('Authorization', sprintf('Bearer %s', $siteClientSettings->key));
    });
});

test('site report gives a site without a key a new one', function (): void {
    $site = Site::factory()->create();
    SiteClientSettings::factory()
        ->for($site)
        ->create(['check' => SiteClientSettingsCheck::ENABLED, 'key' => null]);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 404)]);

    $siteReportCollector = new SiteReportCollector(
        $this->application()->make(CollectorLogger::class),
        new Randomizer(),
        new SiteClient(
            sprintf('/%s', fake()->slug()),
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            $this->application()->make(ScheduledCommands::class),
            $this->application()->make(UrlGenerator::class),
        ),
    );
    $siteReportCollector->siteReport(SiteReport::factory()->for($site)->create());

    expect($site->clientSettings()->sole()->key)
        ->toMatch('/\A[0-9a-f]{64}\z/');
});

test('site report asks a site without a key with the key it gave it', function (): void {
    $site = Site::factory()->create();
    SiteClientSettings::factory()
        ->for($site)
        ->create(['check' => SiteClientSettingsCheck::ENABLED, 'key' => null]);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 404)]);

    $siteReportCollector = new SiteReportCollector(
        $this->application()->make(CollectorLogger::class),
        new Randomizer(),
        new SiteClient(
            sprintf('/%s', fake()->slug()),
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            $this->application()->make(ScheduledCommands::class),
            $this->application()->make(UrlGenerator::class),
        ),
    );
    $siteReportCollector->siteReport(SiteReport::factory()->for($site)->create());

    $http->assertSent(static function (HttpRequest $request) use ($site): bool {
        return $request->hasHeader('Authorization', sprintf('Bearer %s', $site->clientSettings()->sole()->key));
    });
});
