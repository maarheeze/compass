<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\ServerMonitorCollection;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorOperator;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorState;
use Maarheeze\Compass\Models\RequiredServerMonitor;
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

test('has monitor matching is true for a monitor of the type, operator and threshold of the required monitor', function (): void {
    $requiredServerMonitor = RequiredServerMonitor::factory()->create();
    $serverMonitor = ServerMonitor::factory()->create([
        'type' => $requiredServerMonitor->type,
        'operator' => $requiredServerMonitor->operator,
        'threshold' => $requiredServerMonitor->threshold,
    ]);
    $serverMonitors = new ServerMonitorCollection([$serverMonitor]);

    $hasMonitorMatching = $serverMonitors->hasMonitorMatching($requiredServerMonitor);

    expect($hasMonitorMatching)
        ->toBeTrue();
});

test('has monitor matching is false for a monitor of another operator', function (): void {
    $requiredServerMonitor = RequiredServerMonitor::factory()->create(['operator' => ServerMonitorOperator::GTE]);
    $serverMonitor = ServerMonitor::factory()->create([
        'type' => $requiredServerMonitor->type,
        'operator' => ServerMonitorOperator::LTE,
        'threshold' => $requiredServerMonitor->threshold,
    ]);
    $serverMonitors = new ServerMonitorCollection([$serverMonitor]);

    $hasMonitorMatching = $serverMonitors->hasMonitorMatching($requiredServerMonitor);

    expect($hasMonitorMatching)
        ->toBeFalse();
});
