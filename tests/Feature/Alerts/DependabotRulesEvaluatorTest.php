<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\DependabotRulesEvaluator;
use Maarheeze\Compass\Alerts\Types\DependabotComposerConfigDiffers;
use Maarheeze\Compass\Alerts\Types\DependabotNpmConfigDiffers;
use Maarheeze\Compass\Collections\DependabotUpdateEntryCollection;
use Maarheeze\Compass\Collector\Dependabot\DependabotUpdateEntry;
use Maarheeze\Compass\Models\DependabotYml;
use Maarheeze\Compass\Models\Repository;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

test('conditionObservations observes an entry that breaks the rules active now', function (): void {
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

    $dependabotRulesEvaluator = $this->application()->make(DependabotRulesEvaluator::class);
    $conditionObservations = $dependabotRulesEvaluator->conditionObservations($repository);

    $hasActiveObservation = $conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($now, $repository): bool {
        return $conditionObservation->alertType instanceof DependabotNpmConfigDiffers
            && $conditionObservation->subject === $repository
            && $conditionObservation->condition === ConditionState::ACTIVE
            && $conditionObservation->observedAt->equalTo($now);
    });
    expect($hasActiveObservation)
        ->toBeTrue();
});

test('conditionObservations observes entries that follow the rules resolved', function (): void {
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

    $dependabotRulesEvaluator = $this->application()->make(DependabotRulesEvaluator::class);
    $conditionObservations = $dependabotRulesEvaluator->conditionObservations($repository);

    $hasResolvedObservation = $conditionObservations->contains(static function (ConditionObservation $conditionObservation): bool {
        return $conditionObservation->alertType instanceof DependabotNpmConfigDiffers
            && $conditionObservation->condition === ConditionState::RESOLVED;
    });
    expect($hasResolvedObservation)
        ->toBeTrue();
});

test('conditionObservations observes a package ecosystem without rules not applicable now', function (string $alertTypeClass): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $this->setConfiguration('compass.dependabot', []);
    $repository = Repository::factory()->create();

    $dependabotRulesEvaluator = $this->application()->make(DependabotRulesEvaluator::class);
    $conditionObservations = $dependabotRulesEvaluator->conditionObservations($repository);

    $hasNotApplicableObservation = $conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($alertTypeClass, $now, $repository): bool {
        return $conditionObservation->alertType instanceof $alertTypeClass
            && $conditionObservation->subject === $repository
            && $conditionObservation->condition === ConditionState::NOT_APPLICABLE
            && $conditionObservation->observedAt->equalTo($now);
    });
    expect($hasNotApplicableObservation)
        ->toBeTrue();
})->with([
    DependabotComposerConfigDiffers::class,
    DependabotNpmConfigDiffers::class,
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
    $this->setConfiguration('compass.dependabot', [
        'npm' => ['allow.*.dependency-type' => 'not_in:all'],
    ]);
    $repository = Repository::factory()->create([
        'package_lock_version' => fake()->sha1(),
        'source' => $source,
    ]);
    $repository->load('dependabotYml');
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

    $dependabotRulesEvaluator = $this->application()->make(DependabotRulesEvaluator::class);
    $conditionObservations = $dependabotRulesEvaluator->conditionObservations($repository);

    $hasActiveObservation = $conditionObservations->contains(static function (ConditionObservation $conditionObservation): bool {
        return $conditionObservation->alertType instanceof DependabotNpmConfigDiffers
            && $conditionObservation->condition === ConditionState::ACTIVE;
    });
    expect($hasActiveObservation)
        ->toBeTrue();
});
