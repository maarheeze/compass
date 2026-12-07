<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\ServerMonitorAlertEvaluator;
use Maarheeze\Compass\Alerts\Types\ServerMonitorAlert;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorState;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\ServerMonitor;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

test('condition observation observes a server monitor alert now for a server with a monitor in alert', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $server = Server::factory()->create();
    ServerMonitor::factory()->create([
        'server_id' => $server->id,
        'state' => ServerMonitorState::ALERT,
    ]);
    ServerMonitor::factory()->create([
        'server_id' => $server->id,
        'state' => fake()->randomElement([ServerMonitorState::OK, ServerMonitorState::UNKNOWN]),
    ]);

    $serverMonitorAlertEvaluator = $this->application()->make(ServerMonitorAlertEvaluator::class);
    $conditionObservation = $serverMonitorAlertEvaluator->conditionObservation($server);

    expect($conditionObservation?->alertType)
        ->toBeInstanceOf(ServerMonitorAlert::class)
        ->and($conditionObservation?->subject)
        ->toBe($server)
        ->and($conditionObservation?->condition)
        ->toBe(ConditionState::ACTIVE)
        ->and($conditionObservation?->observedAt->equalTo($now))
        ->toBeTrue();
});

test('condition observation observes the server monitor alert resolved for a server whose monitors are ok', function (): void {
    $server = Server::factory()->create();
    ServerMonitor::factory()->create([
        'server_id' => $server->id,
        'state' => ServerMonitorState::OK,
    ]);

    $serverMonitorAlertEvaluator = $this->application()->make(ServerMonitorAlertEvaluator::class);
    $conditionObservation = $serverMonitorAlertEvaluator->conditionObservation($server);

    expect($conditionObservation?->condition)
        ->toBe(ConditionState::RESOLVED);
});

test('condition observation observes the server monitor alert not applicable for a server without monitors', function (): void {
    $server = Server::factory()->create();

    $serverMonitorAlertEvaluator = $this->application()->make(ServerMonitorAlertEvaluator::class);
    $conditionObservation = $serverMonitorAlertEvaluator->conditionObservation($server);

    expect($conditionObservation?->condition)
        ->toBe(ConditionState::NOT_APPLICABLE);
});

test('condition observation observes nothing for a server with a monitor in an unknown state and none in alert', function (): void {
    $server = Server::factory()->create();
    ServerMonitor::factory()->create([
        'server_id' => $server->id,
        'state' => ServerMonitorState::UNKNOWN,
    ]);
    ServerMonitor::factory()->create([
        'server_id' => $server->id,
        'state' => ServerMonitorState::OK,
    ]);

    $serverMonitorAlertEvaluator = $this->application()->make(ServerMonitorAlertEvaluator::class);
    $conditionObservation = $serverMonitorAlertEvaluator->conditionObservation($server);

    expect($conditionObservation)
        ->toBeNull();
});
