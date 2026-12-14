<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\AlertReason;
use Maarheeze\Compass\Alerts\ComposerWarningEvaluator;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\Types\ComposerNotAsRequired;
use Maarheeze\Compass\Analyser\Composer\ComposerWarning;
use Maarheeze\Compass\Models\ComposerJson;
use Maarheeze\Compass\Models\Repository;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

test('conditionObservation observes composer not as required for the repository', function (): void {
    $repository = Repository::factory()->create();

    $composerWarningEvaluator = $this->application()->make(ComposerWarningEvaluator::class);
    $conditionObservation = $composerWarningEvaluator->conditionObservation($repository);

    expect($conditionObservation->alertType)
        ->toBeInstanceOf(ComposerNotAsRequired::class)
        ->and($conditionObservation->subject)
        ->toBe($repository);
});

test('conditionObservation observes a detected composer warning active now with the warning as reason', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $repository = Repository::factory()->create([
        'composer_json_version' => fake()->sha1(),
        'composer_lock_version' => null,
    ]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => 'project',
    ]);

    $composerWarningEvaluator = $this->application()->make(ComposerWarningEvaluator::class);
    $conditionObservation = $composerWarningEvaluator->conditionObservation($repository);

    $isReasonProjectWithoutLock = $conditionObservation->reason instanceof AlertReason
        && $conditionObservation->reason->equals(new AlertReason(ComposerWarning::PROJECT_WITHOUT_LOCK->labelKey(), null));
    expect($conditionObservation->condition)
        ->toBe(ConditionState::ACTIVE)
        ->and($isReasonProjectWithoutLock)
        ->toBeTrue()
        ->and($conditionObservation->observedAt->equalTo($now))
        ->toBeTrue();
});

test('conditionObservation observes a repository without a composer warning resolved without a reason', function (): void {
    $repository = Repository::factory()->create([
        'composer_json_version' => fake()->sha1(),
        'composer_lock_version' => fake()->sha1(),
    ]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => 'project',
    ]);

    $composerWarningEvaluator = $this->application()->make(ComposerWarningEvaluator::class);
    $conditionObservation = $composerWarningEvaluator->conditionObservation($repository);

    expect($conditionObservation->condition)
        ->toBe(ConditionState::RESOLVED)
        ->and($conditionObservation->reason)
        ->toBeNull();
});

test('conditionObservation observes a repository without a composer json not applicable', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => null]);

    $composerWarningEvaluator = $this->application()->make(ComposerWarningEvaluator::class);
    $conditionObservation = $composerWarningEvaluator->conditionObservation($repository);

    expect($conditionObservation->condition)
        ->toBe(ConditionState::NOT_APPLICABLE);
});

test('conditionObservation judges the composer json stored now, not one loaded before', function (): void {
    $repository = Repository::factory()->create([
        'composer_json_version' => fake()->sha1(),
        'composer_lock_version' => null,
    ]);
    $repository->load('composerJson');
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => 'project',
    ]);

    $composerWarningEvaluator = $this->application()->make(ComposerWarningEvaluator::class);
    $conditionObservation = $composerWarningEvaluator->conditionObservation($repository);

    expect($conditionObservation->condition)
        ->toBe(ConditionState::ACTIVE);
});
