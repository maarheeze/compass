<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\RequestException;
use Maarheeze\Compass\Collector\CollectorSchedule;
use Maarheeze\Compass\Collector\Drivers\CompassClient\ClientIncompatible;
use Maarheeze\Compass\Collector\Drivers\CompassClient\ClientNotInstalled;
use Maarheeze\Compass\Collector\Drivers\CompassClient\ClientUnauthorised;
use Maarheeze\Compass\Collector\Drivers\CompassClient\ClientUnreachable;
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
    ]),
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
    $http->fake(['*' => HttpFactory::response(['app_debug' => fake()->boolean()])]);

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
    ]),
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
    ]),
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
})->throws(ClientIncompatible::class);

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
    ]),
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
})->throws(ClientIncompatible::class);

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
    ]),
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
})->throws(ClientIncompatible::class);

test('report throws when the site has no client', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 404)]);

    $siteQuery = new SiteQuery(new SiteClient(
        $this->application()->make(CollectorSchedule::class),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        sprintf('/%s', fake()->slug()),
        fake()->slug(),
        $this->application()->make(UrlGenerator::class),
    ));
    $siteQuery->report(SiteReport::factory()->create(), fake()->sha1());
})->throws(ClientNotInstalled::class);

test('report throws when the site answers without a site report', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(fake()->randomHtml())]);

    $siteQuery = new SiteQuery(new SiteClient(
        $this->application()->make(CollectorSchedule::class),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        sprintf('/%s', fake()->slug()),
        fake()->slug(),
        $this->application()->make(UrlGenerator::class),
    ));
    $siteQuery->report(SiteReport::factory()->create(), fake()->sha1());
})->throws(ClientNotInstalled::class);

test('report throws when the client reports a scheduler without its tasks', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([
        'scheduler' => [
            'last_ran_at' => null,
        ],
    ]),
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
})->throws(ClientIncompatible::class);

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
    ]),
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
})->throws(ClientIncompatible::class);

test('report throws when the client reports none of the known fields', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([fake()->unique()->word() => fake()->word()])]);

    $siteQuery = new SiteQuery(new SiteClient(
        $this->application()->make(CollectorSchedule::class),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        sprintf('/%s', fake()->slug()),
        fake()->slug(),
        $this->application()->make(UrlGenerator::class),
    ));
    $siteQuery->report(SiteReport::factory()->create(), fake()->sha1());
})->throws(ClientIncompatible::class);

test('report throws when the client answers with a list', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response([fake()->word(), fake()->word()])]);

    $siteQuery = new SiteQuery(new SiteClient(
        $this->application()->make(CollectorSchedule::class),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        sprintf('/%s', fake()->slug()),
        fake()->slug(),
        $this->application()->make(UrlGenerator::class),
    ));
    $siteQuery->report(SiteReport::factory()->create(), fake()->sha1());
})->throws(ClientIncompatible::class);

test('report throws when the client refuses the key', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 401)]);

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

test('report throws when the client forbids the request', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 403)]);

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

test('report throws when the client does not take the request method, as an outdated client does', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 405)]);

    $siteQuery = new SiteQuery(new SiteClient(
        $this->application()->make(CollectorSchedule::class),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        sprintf('/%s', fake()->slug()),
        fake()->slug(),
        $this->application()->make(UrlGenerator::class),
    ));
    $siteQuery->report(SiteReport::factory()->create(), fake()->sha1());
})->throws(ClientIncompatible::class);

test('report throws when the site fails', function (): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, 500)]);

    $siteQuery = new SiteQuery(new SiteClient(
        $this->application()->make(CollectorSchedule::class),
        $http,
        $this->application()->make(HttpExchangeLogger::class),
        sprintf('/%s', fake()->slug()),
        fake()->slug(),
        $this->application()->make(UrlGenerator::class),
    ));
    $siteQuery->report(SiteReport::factory()->create(), fake()->sha1());
})->throws(ClientUnreachable::class);

test('report puts the error of the response behind the failure of the site', function (): void {
    $status = fake()->numberBetween(500, 599);
    $http = $this->application()->make(HttpFactory::class);
    $http->fake(['*' => HttpFactory::response(null, $status)]);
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
        ->toThrow(static function (ClientUnreachable $clientUnreachable) use ($status): void {
            $requestException = Assert::isInstanceOf($clientUnreachable->getPrevious(), RequestException::class);

            expect($requestException->response->status())
                ->toBe($status);
        });
});
