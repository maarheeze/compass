<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request as HttpRequest;
use Maarheeze\Compass\Collections\CollectedServerMonitorCollection;
use Maarheeze\Compass\Collector\Drivers\Forge\ForgeClient;
use Maarheeze\Compass\Collector\Drivers\Forge\ServerMonitorsQuery;
use Maarheeze\Compass\Collector\HttpExchangeLogger;
use Maarheeze\Compass\Collector\RequestBudget;
use Maarheeze\Compass\Collector\ServerMonitors\CollectedServerMonitor;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorOperator;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorState;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorType;
use Maarheeze\Compass\Models\Server;
use Webmozart\Assert\Assert;

test('server monitors request the monitors of the server', function (): void {
    $organisation = fake()->slug();
    $server = Server::factory()->create();
    $http = $this->application()->make(HttpFactory::class);
    $http->fake([
        '*' => HttpFactory::response([
            'data' => [],
            'meta' => [
                'next_cursor' => null,
            ],
        ]),
    ]);

    $serverMonitorsQuery = new ServerMonitorsQuery(
        new ForgeClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            fake()->sha1(),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        $organisation,
    );
    $serverMonitorsQuery->serverMonitors($server);

    $http->assertSent(static function (HttpRequest $request) use ($organisation, $server): bool {
        return str_starts_with($request->url(), sprintf(
            'https://forge.laravel.com/api/orgs/%s/servers/%s/monitors?',
            $organisation,
            $server->external_id,
        ));
    });
});

test('server monitors hold the monitors in the response', function (): void {
    $collectedServerMonitor = new CollectedServerMonitor(
        fake()->numerify('####'),
        Assert::isInstanceOf(fake()->randomElement(ServerMonitorType::cases()), ServerMonitorType::class),
        Assert::isInstanceOf(fake()->randomElement(ServerMonitorOperator::cases()), ServerMonitorOperator::class),
        fake()->randomFloat(2, 0, 100),
        ServerMonitorState::OK,
        CarbonImmutable::instance(fake()->dateTime())->startOfSecond(),
    );
    $http = $this->application()->make(HttpFactory::class);
    $http->fake([
        '*' => HttpFactory::response([
            'data' => [
                [
                    'id' => $collectedServerMonitor->externalId,
                    'type' => 'monitors',
                    'attributes' => [
                        'type' => $collectedServerMonitor->type->value,
                        'operator' => $collectedServerMonitor->operator->value,
                        'threshold' => $collectedServerMonitor->threshold,
                        'state' => 'OK',
                        'state_changed_at' => $collectedServerMonitor->stateChangedAt?->toIso8601String(),
                    ],
                ],
            ],
            'meta' => [
                'next_cursor' => null,
            ],
        ]),
    ]);

    $serverMonitorsQuery = new ServerMonitorsQuery(
        new ForgeClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            fake()->sha1(),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    $collectedServerMonitors = $serverMonitorsQuery->serverMonitors(Server::factory()->create());

    expect($collectedServerMonitors)
        ->toEqual(new CollectedServerMonitorCollection([$collectedServerMonitor]));
});

test('server monitors map the state forge reports', function (string $forgeState, ServerMonitorState $serverMonitorState): void {
    $http = $this->application()->make(HttpFactory::class);
    $http->fake([
        '*' => HttpFactory::response([
            'data' => [
                [
                    'id' => fake()->numerify('####'),
                    'type' => 'monitors',
                    'attributes' => [
                        'type' => Assert::isInstanceOf(fake()->randomElement(ServerMonitorType::cases()), ServerMonitorType::class)->value,
                        'operator' => Assert::isInstanceOf(fake()->randomElement(ServerMonitorOperator::cases()), ServerMonitorOperator::class)->value,
                        'threshold' => fake()->numberBetween(1, 100),
                        'state' => $forgeState,
                        'state_changed_at' => null,
                    ],
                ],
            ],
            'meta' => [
                'next_cursor' => null,
            ],
        ]),
    ]);

    $serverMonitorsQuery = new ServerMonitorsQuery(
        new ForgeClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            fake()->sha1(),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    $collectedServerMonitors = $serverMonitorsQuery->serverMonitors(Server::factory()->create());

    expect($collectedServerMonitors->sole()->state)
        ->toBe($serverMonitorState);
})->with([
    'ok' => ['OK', ServerMonitorState::OK],
    'alert' => ['ALERT', ServerMonitorState::ALERT],
    'unknown' => ['UNKNOWN', ServerMonitorState::UNKNOWN],
]);

test('server monitors request the next page from the cursor of the page before it', function (): void {
    $nextCursor = fake()->sha1();
    $http = $this->application()->make(HttpFactory::class);
    $responseSequence = $http->sequence();
    $responseSequence->push([
        'data' => [],
        'meta' => [
            'next_cursor' => $nextCursor,
        ],
    ]);
    $responseSequence->push([
        'data' => [],
        'meta' => [
            'next_cursor' => null,
        ],
    ]);
    $http->fake(['*' => $responseSequence]);

    $serverMonitorsQuery = new ServerMonitorsQuery(
        new ForgeClient(
            $http,
            $this->application()->make(HttpExchangeLogger::class),
            fake()->sha1(),
            new RequestBudget($this->application()->make(RateLimiter::class), fake()->slug(), fake()->numberBetween(10, 100)),
        ),
        fake()->slug(),
    );
    $serverMonitorsQuery->serverMonitors(Server::factory()->create());

    $http->assertSent(static function (HttpRequest $request) use ($nextCursor): bool {
        return $request->data() === [
            'page[size]' => 100,
            'page[cursor]' => $nextCursor,
        ];
    });
});
