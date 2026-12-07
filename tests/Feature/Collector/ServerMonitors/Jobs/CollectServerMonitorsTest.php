<?php

declare(strict_types=1);

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Testing\Fakes\EventFake;
use Maarheeze\Compass\Collector\Events\ServerMonitorsCollected;
use Maarheeze\Compass\Collector\ServerMonitors\Jobs\CollectServerMonitors;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorOperator;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorType;
use Maarheeze\Compass\Models\RequiredServerMonitor;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\ServerMonitor;
use Webmozart\Assert\Assert;

test('handle stores the monitors forge lists for the server', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'forge',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
            'server_pattern' => '/.*/',
        ],
    ]);
    $server = Server::factory()->create(['source' => $source]);
    $externalId = fake()->numerify('####');
    $type = Assert::isInstanceOf(fake()->randomElement(ServerMonitorType::cases()), ServerMonitorType::class);
    $operator = Assert::isInstanceOf(fake()->randomElement(ServerMonitorOperator::cases()), ServerMonitorOperator::class);
    $this->application()
        ->make(HttpFactory::class)
        ->fake([
            '*' => HttpFactory::response([
                'data' => [
                    [
                        'id' => $externalId,
                        'type' => 'monitors',
                        'attributes' => [
                            'type' => $type->value,
                            'operator' => $operator->value,
                            'threshold' => fake()->numberBetween(1, 100),
                            'state' => fake()->randomElement(['OK', 'ALERT', 'UNKNOWN']),
                        ],
                    ],
                ],
                'meta' => [
                    'next_cursor' => null,
                ],
            ]),
        ]);

    $collectServerMonitors = new CollectServerMonitors($server);
    $this->application()->call([$collectServerMonitors, 'handle']);

    $this->assertDatabaseHas(ServerMonitor::class, [
        'server_id' => $server->id,
        'external_id' => $externalId,
        'type' => $type,
        'operator' => $operator,
    ]);
});

test('handle stores the monitors the source requires for the server', function (): void {
    $source = fake()->slug();
    $type = Assert::isInstanceOf(fake()->randomElement(ServerMonitorType::cases()), ServerMonitorType::class);
    $operator = Assert::isInstanceOf(fake()->randomElement(ServerMonitorOperator::cases()), ServerMonitorOperator::class);
    $threshold = fake()->numberBetween(1, 100);
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'forge',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
            'server_pattern' => '/.*/',
            'monitors' => [
                [
                    'type' => $type,
                    'operator' => $operator,
                    'threshold' => $threshold,
                ],
            ],
        ],
    ]);
    $server = Server::factory()->create(['source' => $source]);
    $this->application()
        ->make(HttpFactory::class)
        ->fake([
            '*' => HttpFactory::response([
                'data' => [],
                'meta' => [
                    'next_cursor' => null,
                ],
            ]),
        ]);

    $collectServerMonitors = new CollectServerMonitors($server);
    $this->application()->call([$collectServerMonitors, 'handle']);

    $this->assertDatabaseHas(RequiredServerMonitor::class, [
        'server_id' => $server->id,
        'type' => $type,
        'operator' => $operator,
        'threshold' => $threshold,
    ]);
});

test('handle raises that the monitors of the server were collected', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'forge',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
            'server_pattern' => '/.*/',
        ],
    ]);
    $eventFake = new EventFake($this->application()->make(Dispatcher::class));
    $this->application()->instance(Dispatcher::class, $eventFake);
    $server = Server::factory()->create(['source' => $source]);
    $this->application()
        ->make(HttpFactory::class)
        ->fake([
            '*' => HttpFactory::response([
                'data' => [],
                'meta' => [
                    'next_cursor' => null,
                ],
            ]),
        ]);

    $collectServerMonitors = new CollectServerMonitors($server);
    $this->application()->call([$collectServerMonitors, 'handle']);

    $eventFake->assertDispatched(ServerMonitorsCollected::class, static function (ServerMonitorsCollected $serverMonitorsCollected) use ($server): bool {
        return $serverMonitorsCollected->server === $server;
    });
});

test('lock key is the server', function (): void {
    $server = Server::factory()->create();

    $collectServerMonitors = new CollectServerMonitors($server);
    $lockKey = $collectServerMonitors->lockKey();

    expect($lockKey)
        ->toBe($server->id->toString());
});

test('skips subject is false', function (): void {
    $collectServerMonitors = new CollectServerMonitors(Server::factory()->create());

    $skipsSubject = $collectServerMonitors->skipsSubject();

    expect($skipsSubject)
        ->toBeFalse();
});

test('subject is the server', function (): void {
    $server = Server::factory()->create();

    $collectServerMonitors = new CollectServerMonitors($server);
    $subject = $collectServerMonitors->subject();

    expect($subject)
        ->toBe($server);
});
