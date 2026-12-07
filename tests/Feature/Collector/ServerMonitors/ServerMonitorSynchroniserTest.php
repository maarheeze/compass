<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\CollectedServerMonitorCollection;
use Maarheeze\Compass\Collector\ServerMonitors\CollectedServerMonitor;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorOperator;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorState;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorSynchroniser;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorType;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\ServerMonitor;
use Webmozart\Assert\Assert;

test('store server monitors creates a monitor for a new collected monitor', function (): void {
    $server = Server::factory()->create();
    $collectedServerMonitor = new CollectedServerMonitor(
        fake()->numerify('####'),
        Assert::isInstanceOf(fake()->randomElement(ServerMonitorType::cases()), ServerMonitorType::class),
        Assert::isInstanceOf(fake()->randomElement(ServerMonitorOperator::cases()), ServerMonitorOperator::class),
        fake()->randomFloat(2, 0, 100),
        Assert::isInstanceOf(fake()->randomElement(ServerMonitorState::cases()), ServerMonitorState::class),
        null,
    );

    $serverMonitorSynchroniser = $this->application()->make(ServerMonitorSynchroniser::class);
    $serverMonitorSynchroniser->storeServerMonitors($server, new CollectedServerMonitorCollection([$collectedServerMonitor]));

    $this->assertDatabaseHas(ServerMonitor::class, [
        'server_id' => $server->id,
        'external_id' => $collectedServerMonitor->externalId,
        'type' => $collectedServerMonitor->type,
        'operator' => $collectedServerMonitor->operator,
        'threshold' => $collectedServerMonitor->threshold,
        'state' => $collectedServerMonitor->state,
        'state_changed_at' => null,
    ]);
});

test('store server monitors updates the state of a known monitor', function (): void {
    $serverMonitor = ServerMonitor::factory()->create(['state' => ServerMonitorState::OK]);
    $collectedServerMonitor = new CollectedServerMonitor(
        $serverMonitor->external_id,
        $serverMonitor->type,
        $serverMonitor->operator,
        $serverMonitor->threshold,
        ServerMonitorState::ALERT,
        $serverMonitor->state_changed_at,
    );

    $serverMonitorSynchroniser = $this->application()->make(ServerMonitorSynchroniser::class);
    $serverMonitorSynchroniser->storeServerMonitors($serverMonitor->server, new CollectedServerMonitorCollection([$collectedServerMonitor]));

    $this->assertDatabaseHas(ServerMonitor::class, [
        'id' => $serverMonitor->id,
        'state' => ServerMonitorState::ALERT,
    ]);
});

test('store server monitors deletes a monitor that is no longer collected', function (): void {
    $serverMonitor = ServerMonitor::factory()->create();

    $serverMonitorSynchroniser = $this->application()->make(ServerMonitorSynchroniser::class);
    $serverMonitorSynchroniser->storeServerMonitors($serverMonitor->server, new CollectedServerMonitorCollection());

    $this->assertModelMissing($serverMonitor);
});

test('store server monitors keeps the monitors of another server', function (): void {
    $serverMonitor = ServerMonitor::factory()->create();

    $serverMonitorSynchroniser = $this->application()->make(ServerMonitorSynchroniser::class);
    $serverMonitorSynchroniser->storeServerMonitors(Server::factory()->create(), new CollectedServerMonitorCollection());

    $this->assertModelExists($serverMonitor);
});
