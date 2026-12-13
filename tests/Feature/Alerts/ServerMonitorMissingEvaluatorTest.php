<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\ServerMonitorMissingEvaluator;
use Maarheeze\Compass\Alerts\Types\ServerMonitorMissing;
use Maarheeze\Compass\Models\RequiredServerMonitor;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\ServerMonitor;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

test('condition observation observes a server monitor missing now for a server without a required monitor', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $requiredServerMonitor = RequiredServerMonitor::factory()->create();

    $serverMonitorMissingEvaluator = $this->application()->make(ServerMonitorMissingEvaluator::class);
    $conditionObservation = $serverMonitorMissingEvaluator->conditionObservation($requiredServerMonitor->server);

    expect($conditionObservation->alertType)
        ->toBeInstanceOf(ServerMonitorMissing::class)
        ->and($conditionObservation->subject)
        ->toBe($requiredServerMonitor->server)
        ->and($conditionObservation->condition)
        ->toBe(ConditionState::ACTIVE)
        ->and($conditionObservation->observedAt->equalTo($now))
        ->toBeTrue();
});

test('condition observation observes the server monitor missing resolved for a server with each required monitor', function (): void {
    $requiredServerMonitor = RequiredServerMonitor::factory()->create();
    ServerMonitor::factory()->create([
        'server_id' => $requiredServerMonitor->server_id,
        'type' => $requiredServerMonitor->type,
        'operator' => $requiredServerMonitor->operator,
        'threshold' => $requiredServerMonitor->threshold,
    ]);

    $serverMonitorMissingEvaluator = $this->application()->make(ServerMonitorMissingEvaluator::class);
    $conditionObservation = $serverMonitorMissingEvaluator->conditionObservation($requiredServerMonitor->server);

    expect($conditionObservation->condition)
        ->toBe(ConditionState::RESOLVED);
});

test('condition observation observes the server monitor missing not applicable for a server without required monitors', function (): void {
    $serverMonitor = ServerMonitor::factory()->create();

    $serverMonitorMissingEvaluator = $this->application()->make(ServerMonitorMissingEvaluator::class);
    $conditionObservation = $serverMonitorMissingEvaluator->conditionObservation($serverMonitor->server);

    expect($conditionObservation->condition)
        ->toBe(ConditionState::NOT_APPLICABLE);
});

test('condition observation observes a server monitor missing for a server whose only monitor of a required type differs', function (): void {
    $server = Server::factory()->create();
    $requiredServerMonitor = RequiredServerMonitor::factory()->create([
        'server_id' => $server->id,
        'threshold' => fake()->numberBetween(1, 50),
    ]);
    ServerMonitor::factory()->create([
        'server_id' => $server->id,
        'type' => $requiredServerMonitor->type,
        'operator' => $requiredServerMonitor->operator,
        'threshold' => fake()->numberBetween(51, 100),
    ]);

    $serverMonitorMissingEvaluator = $this->application()->make(ServerMonitorMissingEvaluator::class);
    $conditionObservation = $serverMonitorMissingEvaluator->conditionObservation($server);

    expect($conditionObservation->condition)
        ->toBe(ConditionState::ACTIVE);
});

test('condition observation gives the number of required monitors the server lacks as the reason', function (): void {
    $server = Server::factory()->create();
    $requiredServerMonitorMissingCount = fake()->numberBetween(1, 3);
    RequiredServerMonitor::factory()
        ->count($requiredServerMonitorMissingCount)
        ->create(['server_id' => $server->id]);

    $serverMonitorMissingEvaluator = $this->application()->make(ServerMonitorMissingEvaluator::class);
    $conditionObservation = $serverMonitorMissingEvaluator->conditionObservation($server);

    expect($conditionObservation->reason?->translationKey)
        ->toBe('compass::alert-reason.monitors_missing')
        ->and($conditionObservation->reason?->value)
        ->toBe(sprintf('%d', $requiredServerMonitorMissingCount));
});

test('condition observation gives no reason for a server with each required monitor', function (): void {
    $requiredServerMonitor = RequiredServerMonitor::factory()->create();
    ServerMonitor::factory()->create([
        'server_id' => $requiredServerMonitor->server_id,
        'type' => $requiredServerMonitor->type,
        'operator' => $requiredServerMonitor->operator,
        'threshold' => $requiredServerMonitor->threshold,
    ]);

    $serverMonitorMissingEvaluator = $this->application()->make(ServerMonitorMissingEvaluator::class);
    $conditionObservation = $serverMonitorMissingEvaluator->conditionObservation($requiredServerMonitor->server);

    expect($conditionObservation->reason)
        ->toBeNull();
});
