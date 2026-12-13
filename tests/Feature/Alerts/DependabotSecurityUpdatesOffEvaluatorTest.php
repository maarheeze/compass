<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\DependabotSecurityUpdatesOffEvaluator;
use Maarheeze\Compass\Alerts\Types\DependabotSecurityUpdatesOff;
use Maarheeze\Compass\Collector\DependabotSecurityUpdates\DependabotSecurityUpdatesState;
use Maarheeze\Compass\Models\Repository;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;
use Webmozart\Assert\Assert;

test('conditionObservation observes dependabot security updates off now for a repository whose updates are disabled or paused', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $repository = Repository::factory()->create([
        'dependabot_security_updates_state' => fake()->randomElement([
            DependabotSecurityUpdatesState::DISABLED,
            DependabotSecurityUpdatesState::PAUSED,
        ]),
    ]);

    $dependabotSecurityUpdatesOffEvaluator = $this->application()->make(DependabotSecurityUpdatesOffEvaluator::class);
    $conditionObservation = $dependabotSecurityUpdatesOffEvaluator->conditionObservation($repository);

    expect($conditionObservation?->alertType)
        ->toBeInstanceOf(DependabotSecurityUpdatesOff::class)
        ->and($conditionObservation?->subject)
        ->toBe($repository)
        ->and($conditionObservation?->condition)
        ->toBe(ConditionState::ACTIVE)
        ->and($conditionObservation?->observedAt->equalTo($now))
        ->toBeTrue();
});

test('conditionObservation observes enabled dependabot security updates no longer off now', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $repository = Repository::factory()->create([
        'dependabot_security_updates_state' => DependabotSecurityUpdatesState::ENABLED,
    ]);

    $dependabotSecurityUpdatesOffEvaluator = $this->application()->make(DependabotSecurityUpdatesOffEvaluator::class);
    $conditionObservation = $dependabotSecurityUpdatesOffEvaluator->conditionObservation($repository);

    expect($conditionObservation?->alertType)
        ->toBeInstanceOf(DependabotSecurityUpdatesOff::class)
        ->and($conditionObservation?->subject)
        ->toBe($repository)
        ->and($conditionObservation?->condition)
        ->toBe(ConditionState::RESOLVED)
        ->and($conditionObservation?->observedAt->equalTo($now))
        ->toBeTrue();
});

test('conditionObservation observes nothing for a repository whose dependabot security updates were not collected yet', function (): void {
    $repository = Repository::factory()->create(['dependabot_security_updates_state' => null]);

    $dependabotSecurityUpdatesOffEvaluator = $this->application()->make(DependabotSecurityUpdatesOffEvaluator::class);
    $conditionObservation = $dependabotSecurityUpdatesOffEvaluator->conditionObservation($repository);

    expect($conditionObservation)
        ->toBeNull();
});

test('conditionObservation gives the state of dependabot security updates that are off as the reason', function (): void {
    $dependabotSecurityUpdatesState = Assert::isInstanceOf(fake()->randomElement([
        DependabotSecurityUpdatesState::DISABLED,
        DependabotSecurityUpdatesState::PAUSED,
    ]), DependabotSecurityUpdatesState::class);
    $repository = Repository::factory()->create(['dependabot_security_updates_state' => $dependabotSecurityUpdatesState]);

    $dependabotSecurityUpdatesOffEvaluator = $this->application()->make(DependabotSecurityUpdatesOffEvaluator::class);
    $conditionObservation = $dependabotSecurityUpdatesOffEvaluator->conditionObservation($repository);

    expect($conditionObservation?->reason?->translationKey)
        ->toBe($dependabotSecurityUpdatesState->labelKey())
        ->and($conditionObservation?->reason?->value)
        ->toBeNull();
});

test('conditionObservation gives no reason for enabled dependabot security updates', function (): void {
    $repository = Repository::factory()->create([
        'dependabot_security_updates_state' => DependabotSecurityUpdatesState::ENABLED,
    ]);

    $dependabotSecurityUpdatesOffEvaluator = $this->application()->make(DependabotSecurityUpdatesOffEvaluator::class);
    $conditionObservation = $dependabotSecurityUpdatesOffEvaluator->conditionObservation($repository);

    expect($conditionObservation?->reason)
        ->toBeNull();
});
