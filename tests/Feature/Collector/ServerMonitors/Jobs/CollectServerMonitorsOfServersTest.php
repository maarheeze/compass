<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\ServerMonitors\Jobs\CollectServerMonitors;
use Maarheeze\Compass\Collector\ServerMonitors\Jobs\CollectServerMonitorsOfServers;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Uuid\Uuid;
use Webmozart\Assert\Assert;

test('handle adds the collection of the monitors of a server of its source to its batch', function (): void {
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

    [$collectServerMonitorsOfServers, $batchFake] = new CollectServerMonitorsOfServers($source)->withFakeBatch();
    $this->application()->call([$collectServerMonitorsOfServers, 'handle']);

    $addedServerIds = array_map(
        static function (mixed $collectServerMonitors): Uuid {
            return Assert::isInstanceOf($collectServerMonitors, CollectServerMonitors::class)->server->id;
        },
        $batchFake->added,
    );

    expect($addedServerIds)
        ->toEqual([$server->id]);
});

test('handle leaves out a server of another source', function (): void {
    $source = fake()->unique()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'forge',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
            'server_pattern' => '/.*/',
        ],
    ]);
    Server::factory()->create(['source' => fake()->unique()->slug()]);

    [$collectServerMonitorsOfServers, $batchFake] = new CollectServerMonitorsOfServers($source)->withFakeBatch();
    $this->application()->call([$collectServerMonitorsOfServers, 'handle']);

    expect($batchFake->added)
        ->toBe([]);
});

test('handle refuses a source without a server monitors collector', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => fake()->slug(),
        ],
    ]);
    Server::factory()->create(['source' => $source]);

    [$collectServerMonitorsOfServers] = new CollectServerMonitorsOfServers($source)->withFakeBatch();
    $this->application()->call([$collectServerMonitorsOfServers, 'handle']);
})->throws(InvalidArgumentException::class);

test('lock key is the source', function (): void {
    $source = fake()->slug();

    $collectServerMonitorsOfServers = new CollectServerMonitorsOfServers($source);
    $lockKey = $collectServerMonitorsOfServers->lockKey();

    expect($lockKey)
        ->toBe($source);
});
