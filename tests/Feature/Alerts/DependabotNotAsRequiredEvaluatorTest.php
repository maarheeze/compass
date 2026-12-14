<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\AlertReason;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\DependabotNotAsRequiredEvaluator;
use Maarheeze\Compass\Alerts\Types\DependabotComposerNotAsRequired;
use Maarheeze\Compass\Alerts\Types\DependabotNpmNotAsRequired;
use Maarheeze\Compass\Analyser\Dependabot\DependabotNotAsRequiredCause;
use Maarheeze\Compass\Collections\DependabotUpdateEntryCollection;
use Maarheeze\Compass\Collector\Dependabot\DependabotUpdateEntry;
use Maarheeze\Compass\Models\DependabotYml;
use Maarheeze\Compass\Models\Repository;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

test('conditionObservations observes a missing entry active now with its cause as reason', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $repository = Repository::factory()->create([
        'package_lock_version' => fake()->sha1(),
        'source' => $source,
    ]);

    $dependabotNotAsRequiredEvaluator = $this->application()->make(DependabotNotAsRequiredEvaluator::class);
    $conditionObservations = $dependabotNotAsRequiredEvaluator->conditionObservations($repository);

    $hasActiveObservation = $conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($now, $repository): bool {
        return $conditionObservation->alertType instanceof DependabotNpmNotAsRequired
            && $conditionObservation->subject === $repository
            && $conditionObservation->condition === ConditionState::ACTIVE
            && $conditionObservation->reason instanceof AlertReason
            && $conditionObservation->reason->equals(new AlertReason(DependabotNotAsRequiredCause::MISSING_ENTRY->labelKey(), null))
            && $conditionObservation->observedAt->equalTo($now);
    });
    expect($hasActiveObservation)
        ->toBeTrue();
});

test('conditionObservations observes an unreadable file active with its cause as reason', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $repository = Repository::factory()->create([
        'package_lock_version' => fake()->sha1(),
        'source' => $source,
    ]);
    DependabotYml::factory()->create([
        'repository_id' => $repository->id,
        'update_entries' => new DependabotUpdateEntryCollection(),
        'is_readable' => false,
    ]);

    $dependabotNotAsRequiredEvaluator = $this->application()->make(DependabotNotAsRequiredEvaluator::class);
    $conditionObservations = $dependabotNotAsRequiredEvaluator->conditionObservations($repository);

    $hasActiveObservation = $conditionObservations->contains(static function (ConditionObservation $conditionObservation): bool {
        return $conditionObservation->alertType instanceof DependabotNpmNotAsRequired
            && $conditionObservation->condition === ConditionState::ACTIVE
            && $conditionObservation->reason instanceof AlertReason
            && $conditionObservation->reason->equals(new AlertReason(DependabotNotAsRequiredCause::UNREADABLE_FILE->labelKey(), null));
    });
    expect($hasActiveObservation)
        ->toBeTrue();
});

test('conditionObservations observes an entry that breaks the rules active with its cause as reason', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $this->setConfiguration('compass.dependabot', [
        'npm' => ['allow.*.dependency-type' => 'not_in:all'],
    ]);
    $repository = Repository::factory()->create([
        'package_lock_version' => fake()->sha1(),
        'source' => $source,
    ]);
    DependabotYml::factory()->create([
        'repository_id' => $repository->id,
        'update_entries' => new DependabotUpdateEntryCollection([
            new DependabotUpdateEntry([
                'package-ecosystem' => 'npm',
                'directory' => '/',
                'allow' => [['dependency-type' => 'all']],
            ]),
        ]),
    ]);

    $dependabotNotAsRequiredEvaluator = $this->application()->make(DependabotNotAsRequiredEvaluator::class);
    $conditionObservations = $dependabotNotAsRequiredEvaluator->conditionObservations($repository);

    $hasActiveObservation = $conditionObservations->contains(static function (ConditionObservation $conditionObservation): bool {
        return $conditionObservation->alertType instanceof DependabotNpmNotAsRequired
            && $conditionObservation->condition === ConditionState::ACTIVE
            && $conditionObservation->reason instanceof AlertReason
            && $conditionObservation->reason->equals(new AlertReason(DependabotNotAsRequiredCause::BROKEN_RULE->labelKey(), null));
    });
    expect($hasActiveObservation)
        ->toBeTrue();
});

test('conditionObservations observes an entry that follows the rules resolved without a reason', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $this->setConfiguration('compass.dependabot', [
        'npm' => ['allow.*.dependency-type' => 'not_in:all'],
    ]);
    $repository = Repository::factory()->create([
        'package_lock_version' => fake()->sha1(),
        'source' => $source,
    ]);
    DependabotYml::factory()->create([
        'repository_id' => $repository->id,
        'update_entries' => new DependabotUpdateEntryCollection([
            new DependabotUpdateEntry([
                'package-ecosystem' => 'npm',
                'directory' => '/',
                'allow' => [['dependency-type' => 'direct']],
            ]),
        ]),
    ]);

    $dependabotNotAsRequiredEvaluator = $this->application()->make(DependabotNotAsRequiredEvaluator::class);
    $conditionObservations = $dependabotNotAsRequiredEvaluator->conditionObservations($repository);

    $hasResolvedObservation = $conditionObservations->contains(static function (ConditionObservation $conditionObservation): bool {
        return $conditionObservation->alertType instanceof DependabotNpmNotAsRequired
            && $conditionObservation->condition === ConditionState::RESOLVED
            && $conditionObservation->reason === null;
    });
    expect($hasResolvedObservation)
        ->toBeTrue();
});

test('conditionObservations observes a package ecosystem the repository does not need not applicable now', function (string $alertTypeClass): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $repository = Repository::factory()->create([
        'composer_json_version' => null,
        'package_lock_version' => null,
        'source' => $source,
    ]);

    $dependabotNotAsRequiredEvaluator = $this->application()->make(DependabotNotAsRequiredEvaluator::class);
    $conditionObservations = $dependabotNotAsRequiredEvaluator->conditionObservations($repository);

    $hasNotApplicableObservation = $conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($alertTypeClass, $now, $repository): bool {
        return $conditionObservation->alertType instanceof $alertTypeClass
            && $conditionObservation->subject === $repository
            && $conditionObservation->condition === ConditionState::NOT_APPLICABLE
            && $conditionObservation->observedAt->equalTo($now);
    });
    expect($hasNotApplicableObservation)
        ->toBeTrue();
})->with([
    DependabotComposerNotAsRequired::class,
    DependabotNpmNotAsRequired::class,
]);

test('conditionObservations judges the dependabot yml stored now, not one loaded before', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => 'github',
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
        ],
    ]);
    $repository = Repository::factory()->create([
        'package_lock_version' => fake()->sha1(),
        'source' => $source,
    ]);
    $repository->load('dependabotYml');
    DependabotYml::factory()
        ->updatingPackageEcosystem('npm')
        ->create(['repository_id' => $repository->id]);

    $dependabotNotAsRequiredEvaluator = $this->application()->make(DependabotNotAsRequiredEvaluator::class);
    $conditionObservations = $dependabotNotAsRequiredEvaluator->conditionObservations($repository);

    $hasResolvedObservation = $conditionObservations->contains(static function (ConditionObservation $conditionObservation): bool {
        return $conditionObservation->alertType instanceof DependabotNpmNotAsRequired
            && $conditionObservation->condition === ConditionState::RESOLVED;
    });
    expect($hasResolvedObservation)
        ->toBeTrue();
});
