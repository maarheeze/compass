<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\ComposerWarningEvaluator;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\Types\ComposerLibraryWithLock;
use Maarheeze\Compass\Alerts\Types\ComposerProjectWithoutLock;
use Maarheeze\Compass\Alerts\Types\ComposerTypeMissing;
use Maarheeze\Compass\Alerts\Types\ComposerTypeUnknown;
use Maarheeze\Compass\Models\ComposerJson;
use Maarheeze\Compass\Models\Repository;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

test('conditionObservations observes the detected composer warning active now', function (): void {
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
    $conditionObservations = $composerWarningEvaluator->conditionObservations($repository);

    $hasActiveObservation = $conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($now, $repository): bool {
        return $conditionObservation->alertType instanceof ComposerProjectWithoutLock
            && $conditionObservation->subject === $repository
            && $conditionObservation->condition === ConditionState::ACTIVE
            && $conditionObservation->observedAt->equalTo($now);
    });
    expect($hasActiveObservation)
        ->toBeTrue();
});

test('conditionObservations observes the composer warnings that are not detected resolved now', function (string $alertTypeClass): void {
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
    $conditionObservations = $composerWarningEvaluator->conditionObservations($repository);

    $hasResolvedObservation = $conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($alertTypeClass, $now, $repository): bool {
        return $conditionObservation->alertType instanceof $alertTypeClass
            && $conditionObservation->subject === $repository
            && $conditionObservation->condition === ConditionState::RESOLVED
            && $conditionObservation->observedAt->equalTo($now);
    });
    expect($hasResolvedObservation)
        ->toBeTrue();
})->with([
    ComposerTypeMissing::class,
    ComposerTypeUnknown::class,
]);

test('conditionObservations observes library with lock not applicable now for a project', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => 'project',
    ]);

    $composerWarningEvaluator = $this->application()->make(ComposerWarningEvaluator::class);
    $conditionObservations = $composerWarningEvaluator->conditionObservations($repository);

    $hasNotApplicableObservation = $conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($now, $repository): bool {
        return $conditionObservation->alertType instanceof ComposerLibraryWithLock
            && $conditionObservation->subject === $repository
            && $conditionObservation->condition === ConditionState::NOT_APPLICABLE
            && $conditionObservation->observedAt->equalTo($now);
    });
    expect($hasNotApplicableObservation)
        ->toBeTrue();
});

test('conditionObservations observes every composer warning not applicable now for a repository without a composer json', function (string $alertTypeClass): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $repository = Repository::factory()->create(['composer_json_version' => null]);

    $composerWarningEvaluator = $this->application()->make(ComposerWarningEvaluator::class);
    $conditionObservations = $composerWarningEvaluator->conditionObservations($repository);

    $hasNotApplicableObservation = $conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($alertTypeClass, $now, $repository): bool {
        return $conditionObservation->alertType instanceof $alertTypeClass
            && $conditionObservation->subject === $repository
            && $conditionObservation->condition === ConditionState::NOT_APPLICABLE
            && $conditionObservation->observedAt->equalTo($now);
    });
    expect($hasNotApplicableObservation)
        ->toBeTrue();
})->with([
    ComposerLibraryWithLock::class,
    ComposerTypeMissing::class,
    ComposerProjectWithoutLock::class,
    ComposerTypeUnknown::class,
]);

test('conditionObservations judges the composer json stored now, not one loaded before', function (): void {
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
    $conditionObservations = $composerWarningEvaluator->conditionObservations($repository);

    $hasActiveObservation = $conditionObservations->contains(static function (ConditionObservation $conditionObservation): bool {
        return $conditionObservation->alertType instanceof ComposerProjectWithoutLock
            && $conditionObservation->condition === ConditionState::ACTIVE;
    });
    expect($hasActiveObservation)
        ->toBeTrue();
});
