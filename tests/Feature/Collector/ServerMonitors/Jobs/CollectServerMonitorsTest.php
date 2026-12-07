<?php

declare(strict_types=1);

use Illuminate\Http\Client\Factory as HttpFactory;
use Maarheeze\Compass\Collector\ServerMonitors\Jobs\CollectServerMonitors;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorOperator;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorType;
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
                            'state_changed_at' => null,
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
