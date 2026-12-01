<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\RequestException;
use Maarheeze\Compass\Collector\CollectorSchedule;
use Maarheeze\Compass\Collector\Drivers\CompassClient\ClientIncorrect;
use Maarheeze\Compass\Collector\Drivers\CompassClient\ClientUnauthorised;
use Maarheeze\Compass\Collector\Drivers\CompassClient\ClientUnknown;
use Maarheeze\Compass\Collector\Drivers\CompassClient\SiteClient;
use Maarheeze\Compass\Collector\Drivers\CompassClient\SiteQuery;
use Maarheeze\Compass\Collector\HttpExchangeLogger;
use Maarheeze\Compass\Collector\SiteEndpoint\EndpointPath;
use Maarheeze\Compass\Collector\SiteReports\CollectedScheduledTask;
use Maarheeze\Compass\Collector\SiteReports\CollectedScheduler;
use Maarheeze\Compass\Collector\SiteReports\CollectedSiteEndpoint;
use Maarheeze\Compass\Models\SiteReport;
use Webmozart\Assert\Assert;

test('report holds what the client reported', function (): void {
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

    $siteQuery = new SiteQuery(new SiteClient(
        $this->application()->make(CollectorSchedule::class),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        sprintf('/%s', fake()->slug()),
        fake()->slug(),
        $this->application()->make(UrlGenerator::class),
    ));
    $clientReport = $siteQuery->report(SiteReport::factory()->create(), fake()->sha1());

    expect($clientReport)
        ->appDebug
        ->toBe($appDebug)
        ->appEnv
        ->toBe($appEnv)
        ->appName
        ->toBe($appName)
        ->maintenanceMode
        ->toBe($maintenanceMode)
        ->endpoints
        ->toEqual([new CollectedSiteEndpoint(new EndpointPath($path), $frequencyMinutes)])
        ->queueDriver
        ->toBe($queueDriver)
        ->scheduler
        ->toEqual(new CollectedScheduler($schedulerLastRanAt, [new CollectedScheduledTask($command, $expression)]));
});

test('report holds nothing for the fields the client did not report', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(['app_debug' => fake()->boolean()], 200, ['X-Compass-Client' => fake()->semver()])]);

    $siteQuery = new SiteQuery(new SiteClient(
        $this->application()->make(CollectorSchedule::class),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        sprintf('/%s', fake()->slug()),
        fake()->slug(),
        $this->application()->make(UrlGenerator::class),
    ));
    $clientReport = $siteQuery->report(SiteReport::factory()->create(), fake()->sha1());

    expect($clientReport)
        ->appEnv
        ->toBeNull()
        ->appName
        ->toBeNull()
        ->endpoints
        ->toBeNull()
        ->maintenanceMode
        ->toBeNull()
        ->queueDriver
        ->toBeNull()
        ->scheduler
        ->toBeNull();
});

test('report holds no last run when the scheduler never ran', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([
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

    $siteQuery = new SiteQuery(new SiteClient(
        $this->application()->make(CollectorSchedule::class),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        sprintf('/%s', fake()->slug()),
        fake()->slug(),
        $this->application()->make(UrlGenerator::class),
    ));
    $clientReport = $siteQuery->report(SiteReport::factory()->create(), fake()->sha1());

    expect($clientReport->scheduler)
        ->toEqual(new CollectedScheduler(null, []));
});

test('report throws when the client reports a scheduled task without an expression', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([
        'app_debug' => fake()->boolean(),
        'app_env' => fake()->word(),
        'app_name' => fake()->company(),
        'maintenance_mode' => fake()->boolean(),
        'endpoints' => [],
        'scheduler' => [
            'last_ran_at' => null,
            'tasks' => [
                [
                    'command' => sprintf('php artisan %s', fake()->slug()),
                ],
            ],
        ],
        'queue_driver' => fake()->slug(),
    ], 200, ['X-Compass-Client' => fake()->semver()]),
    ]);

    $siteQuery = new SiteQuery(new SiteClient(
        $this->application()->make(CollectorSchedule::class),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        sprintf('/%s', fake()->slug()),
        fake()->slug(),
        $this->application()->make(UrlGenerator::class),
    ));
    $siteQuery->report(SiteReport::factory()->create(), fake()->sha1());
})->throws(ClientIncorrect::class);

test('report throws when the client reports an endpoint without a frequency', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([
        'app_debug' => fake()->boolean(),
        'app_env' => fake()->word(),
        'app_name' => fake()->company(),
        'maintenance_mode' => fake()->boolean(),
        'endpoints' => [
            [
                'path' => sprintf('/%s', fake()->slug()),
            ],
        ],
        'scheduler' => [
            'last_ran_at' => null,
            'tasks' => [],
        ],
        'queue_driver' => fake()->slug(),
    ], 200, ['X-Compass-Client' => fake()->semver()]),
    ]);

    $siteQuery = new SiteQuery(new SiteClient(
        $this->application()->make(CollectorSchedule::class),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        sprintf('/%s', fake()->slug()),
        fake()->slug(),
        $this->application()->make(UrlGenerator::class),
    ));
    $siteQuery->report(SiteReport::factory()->create(), fake()->sha1());
})->throws(ClientIncorrect::class);

test('report throws when the client reports an endpoint as a bare path', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([
        'app_debug' => fake()->boolean(),
        'app_env' => fake()->word(),
        'app_name' => fake()->company(),
        'maintenance_mode' => fake()->boolean(),
        'endpoints' => [sprintf('/%s', fake()->slug())],
        'scheduler' => [
            'last_ran_at' => null,
            'tasks' => [],
        ],
        'queue_driver' => fake()->slug(),
    ], 200, ['X-Compass-Client' => fake()->semver()]),
    ]);

    $siteQuery = new SiteQuery(new SiteClient(
        $this->application()->make(CollectorSchedule::class),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        sprintf('/%s', fake()->slug()),
        fake()->slug(),
        $this->application()->make(UrlGenerator::class),
    ));
    $siteQuery->report(SiteReport::factory()->create(), fake()->sha1());
})->throws(ClientIncorrect::class);

test('report throws when the site answers without the client header', function (int $status): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(['app_debug' => fake()->boolean()], $status)]);

    $siteQuery = new SiteQuery(new SiteClient(
        $this->application()->make(CollectorSchedule::class),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        sprintf('/%s', fake()->slug()),
        fake()->slug(),
        $this->application()->make(UrlGenerator::class),
    ));
    $siteQuery->report(SiteReport::factory()->create(), fake()->sha1());
})->throws(ClientUnknown::class)->with([
    'ok' => [200],
    'unauthorized' => [401],
    'forbidden' => [403],
    'not found' => [404],
    'method not allowed' => [405],
    'server error' => [500],
    'bad gateway' => [502],
]);
test('report throws when the client answers without a site report', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(fake()->randomHtml(), 200, ['X-Compass-Client' => fake()->semver()])]);

    $siteQuery = new SiteQuery(new SiteClient(
        $this->application()->make(CollectorSchedule::class),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        sprintf('/%s', fake()->slug()),
        fake()->slug(),
        $this->application()->make(UrlGenerator::class),
    ));
    $siteQuery->report(SiteReport::factory()->create(), fake()->sha1());
})->throws(ClientIncorrect::class);

test('report throws when the client reports a scheduler without its tasks', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([
        'scheduler' => [
            'last_ran_at' => null,
        ],
    ], 200, ['X-Compass-Client' => fake()->semver()]),
    ]);

    $siteQuery = new SiteQuery(new SiteClient(
        $this->application()->make(CollectorSchedule::class),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        sprintf('/%s', fake()->slug()),
        fake()->slug(),
        $this->application()->make(UrlGenerator::class),
    ));
    $siteQuery->report(SiteReport::factory()->create(), fake()->sha1());
})->throws(ClientIncorrect::class);

test('report throws when the client reports a field of another type', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([
        'app_debug' => fake()->word(),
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

    $siteQuery = new SiteQuery(new SiteClient(
        $this->application()->make(CollectorSchedule::class),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        sprintf('/%s', fake()->slug()),
        fake()->slug(),
        $this->application()->make(UrlGenerator::class),
    ));
    $siteQuery->report(SiteReport::factory()->create(), fake()->sha1());
})->throws(ClientIncorrect::class);

test('report throws when the client reports none of the known fields', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([fake()->unique()->word() => fake()->word()], 200, ['X-Compass-Client' => fake()->semver()])]);

    $siteQuery = new SiteQuery(new SiteClient(
        $this->application()->make(CollectorSchedule::class),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        sprintf('/%s', fake()->slug()),
        fake()->slug(),
        $this->application()->make(UrlGenerator::class),
    ));
    $siteQuery->report(SiteReport::factory()->create(), fake()->sha1());
})->throws(ClientIncorrect::class);

test('report throws when the client answers with a list', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([fake()->word(), fake()->word()], 200, ['X-Compass-Client' => fake()->semver()])]);

    $siteQuery = new SiteQuery(new SiteClient(
        $this->application()->make(CollectorSchedule::class),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        sprintf('/%s', fake()->slug()),
        fake()->slug(),
        $this->application()->make(UrlGenerator::class),
    ));
    $siteQuery->report(SiteReport::factory()->create(), fake()->sha1());
})->throws(ClientIncorrect::class);

test('report throws when the client refuses the key', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 401, ['X-Compass-Client' => fake()->semver()])]);

    $siteQuery = new SiteQuery(new SiteClient(
        $this->application()->make(CollectorSchedule::class),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        sprintf('/%s', fake()->slug()),
        fake()->slug(),
        $this->application()->make(UrlGenerator::class),
    ));
    $siteQuery->report(SiteReport::factory()->create(), fake()->sha1());
})->throws(ClientUnauthorised::class);

test('report throws when the client fails', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 500, ['X-Compass-Client' => fake()->semver()])]);

    $siteQuery = new SiteQuery(new SiteClient(
        $this->application()->make(CollectorSchedule::class),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        sprintf('/%s', fake()->slug()),
        fake()->slug(),
        $this->application()->make(UrlGenerator::class),
    ));
    $siteQuery->report(SiteReport::factory()->create(), fake()->sha1());
})->throws(ClientIncorrect::class);

test('report puts the error of the response behind the failure of the client', function (): void {
    $status = fake()->numberBetween(500, 599);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, $status, ['X-Compass-Client' => fake()->semver()])]);
    $siteReport = SiteReport::factory()->create();

    $siteQuery = new SiteQuery(new SiteClient(
        $this->application()->make(CollectorSchedule::class),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        sprintf('/%s', fake()->slug()),
        fake()->slug(),
        $this->application()->make(UrlGenerator::class),
    ));

    expect(static function () use ($siteQuery, $siteReport) {
        return $siteQuery->report($siteReport, fake()->sha1());
    })
        ->toThrow(static function (ClientIncorrect $clientIncorrect) use ($status): void {
            $requestException = Assert::isInstanceOf($clientIncorrect->getPrevious(), RequestException::class);

            expect($requestException->response->status())
                ->toBe($status);
        });
});
