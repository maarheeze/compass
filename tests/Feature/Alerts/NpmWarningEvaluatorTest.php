<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\NpmWarningEvaluator;
use Maarheeze\Compass\Alerts\Types\NpmWithoutLock;
use Maarheeze\Compass\Models\PackageJson;
use Maarheeze\Compass\Models\Repository;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

test('conditionObservations observes the detected npm warning active now', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $repository = Repository::factory()->create([
        'package_json_version' => fake()->sha1(),
        'package_lock_version' => null,
    ]);
    PackageJson::factory()->create(['repository_id' => $repository->id]);

    $npmWarningEvaluator = $this->application()->make(NpmWarningEvaluator::class);
    $conditionObservations = $npmWarningEvaluator->conditionObservations($repository);

    $hasActiveObservation = $conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($now, $repository): bool {
        return $conditionObservation->alertType instanceof NpmWithoutLock
            && $conditionObservation->subject === $repository
            && $conditionObservation->condition === ConditionState::ACTIVE
            && $conditionObservation->observedAt->equalTo($now);
    });
    expect($hasActiveObservation)
        ->toBeTrue();
});

test('conditionObservations observes the npm warning that is not detected resolved now', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $repository = Repository::factory()->create([
        'package_json_version' => fake()->sha1(),
        'package_lock_version' => fake()->sha1(),
    ]);
    PackageJson::factory()->create(['repository_id' => $repository->id]);

    $npmWarningEvaluator = $this->application()->make(NpmWarningEvaluator::class);
    $conditionObservations = $npmWarningEvaluator->conditionObservations($repository);

    $hasResolvedObservation = $conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($now, $repository): bool {
        return $conditionObservation->alertType instanceof NpmWithoutLock
            && $conditionObservation->subject === $repository
            && $conditionObservation->condition === ConditionState::RESOLVED
            && $conditionObservation->observedAt->equalTo($now);
    });
    expect($hasResolvedObservation)
        ->toBeTrue();
});

test('conditionObservations observes the npm warning not applicable now for a repository without a package json', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $repository = Repository::factory()->create(['package_json_version' => null]);

    $npmWarningEvaluator = $this->application()->make(NpmWarningEvaluator::class);
    $conditionObservations = $npmWarningEvaluator->conditionObservations($repository);

    $hasNotApplicableObservation = $conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($now, $repository): bool {
        return $conditionObservation->alertType instanceof NpmWithoutLock
            && $conditionObservation->subject === $repository
            && $conditionObservation->condition === ConditionState::NOT_APPLICABLE
            && $conditionObservation->observedAt->equalTo($now);
    });
    expect($hasNotApplicableObservation)
        ->toBeTrue();
});

test('conditionObservations judges the package json stored now, not one loaded before', function (): void {
    $repository = Repository::factory()->create([
        'package_json_version' => fake()->sha1(),
        'package_lock_version' => null,
    ]);
    $repository->load('packageJson');
    PackageJson::factory()->create(['repository_id' => $repository->id]);

    $npmWarningEvaluator = $this->application()->make(NpmWarningEvaluator::class);
    $conditionObservations = $npmWarningEvaluator->conditionObservations($repository);

    $hasActiveObservation = $conditionObservations->contains(static function (ConditionObservation $conditionObservation): bool {
        return $conditionObservation->alertType instanceof NpmWithoutLock
            && $conditionObservation->condition === ConditionState::ACTIVE;
    });
    expect($hasActiveObservation)
        ->toBeTrue();
});
