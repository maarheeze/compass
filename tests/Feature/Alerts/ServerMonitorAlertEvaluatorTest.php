<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\ServerMonitorAlertEvaluator;
use Maarheeze\Compass\Alerts\Types\ServerMonitorAlert;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorState;
use Maarheeze\Compass\Models\ServerMonitor;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

test('condition observation observes a server monitor alert now for a monitor in alert', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $serverMonitor = ServerMonitor::factory()->create(['state' => ServerMonitorState::ALERT]);

    $serverMonitorAlertEvaluator = $this->application()->make(ServerMonitorAlertEvaluator::class);
    $conditionObservation = $serverMonitorAlertEvaluator->conditionObservation($serverMonitor);

    expect($conditionObservation?->alertType)
        ->toBeInstanceOf(ServerMonitorAlert::class)
        ->and($conditionObservation?->subject)
        ->toBe($serverMonitor)
        ->and($conditionObservation?->condition)
        ->toBe(ConditionState::ACTIVE)
        ->and($conditionObservation?->observedAt->equalTo($now))
        ->toBeTrue();
});

test('condition observation observes the server monitor alert resolved for a monitor that is ok', function (): void {
    $serverMonitor = ServerMonitor::factory()->create(['state' => ServerMonitorState::OK]);

    $serverMonitorAlertEvaluator = $this->application()->make(ServerMonitorAlertEvaluator::class);
    $conditionObservation = $serverMonitorAlertEvaluator->conditionObservation($serverMonitor);

    expect($conditionObservation?->condition)
        ->toBe(ConditionState::RESOLVED);
});

test('condition observation observes nothing for a monitor in an unknown state', function (): void {
    $serverMonitor = ServerMonitor::factory()->create(['state' => ServerMonitorState::UNKNOWN]);

    $serverMonitorAlertEvaluator = $this->application()->make(ServerMonitorAlertEvaluator::class);
    $conditionObservation = $serverMonitorAlertEvaluator->conditionObservation($serverMonitor);

    expect($conditionObservation)
        ->toBeNull();
});
