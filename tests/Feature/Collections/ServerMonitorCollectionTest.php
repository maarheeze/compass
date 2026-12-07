<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\ServerMonitorCollection;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorState;
use Maarheeze\Compass\Models\ServerMonitor;

test('has monitor in state is true for the state of a monitor', function (): void {
    $serverMonitor = ServerMonitor::factory()->create();
    $serverMonitors = new ServerMonitorCollection([$serverMonitor]);

    $hasMonitorInState = $serverMonitors->hasMonitorInState($serverMonitor->state);

    expect($hasMonitorInState)
        ->toBeTrue();
});

test('has monitor in state is false for a state no monitor is in', function (): void {
    $serverMonitor = ServerMonitor::factory()->create(['state' => ServerMonitorState::OK]);
    $serverMonitors = new ServerMonitorCollection([$serverMonitor]);

    $hasMonitorInState = $serverMonitors->hasMonitorInState(ServerMonitorState::ALERT);

    expect($hasMonitorInState)
        ->toBeFalse();
});
