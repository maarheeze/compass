<?php

declare(strict_types=1);

use Maarheeze\Compass\Analyser\Composer\MinimumStabilityChecker;
use Maarheeze\Compass\Models\ComposerJson;
use Maarheeze\Compass\Models\Repository;

test('is stable is false for a minimum stability below stable without prefer stable', function (string $minimumStability): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'minimum_stability' => $minimumStability,
        'prefer_stable' => false,
    ]);

    $minimumStabilityChecker = $this->application()->make(MinimumStabilityChecker::class);
    $isStable = $minimumStabilityChecker->isStable($repository);

    expect($isStable)
        ->toBeFalse();
})->with(['RC', 'beta', 'alpha', 'dev']);

test('is stable is true for a minimum stability below stable with prefer stable', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'minimum_stability' => fake()->randomElement(['RC', 'beta', 'alpha', 'dev']),
        'prefer_stable' => true,
    ]);

    $minimumStabilityChecker = $this->application()->make(MinimumStabilityChecker::class);
    $isStable = $minimumStabilityChecker->isStable($repository);

    expect($isStable)
        ->toBeTrue();
});

test('is stable is true for a minimum stability of stable', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'minimum_stability' => 'stable',
        'prefer_stable' => false,
    ]);

    $minimumStabilityChecker = $this->application()->make(MinimumStabilityChecker::class);
    $isStable = $minimumStabilityChecker->isStable($repository);

    expect($isStable)
        ->toBeTrue();
});

test('is stable is true without a minimum stability', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'minimum_stability' => null,
        'prefer_stable' => false,
    ]);

    $minimumStabilityChecker = $this->application()->make(MinimumStabilityChecker::class);
    $isStable = $minimumStabilityChecker->isStable($repository);

    expect($isStable)
        ->toBeTrue();
});

test('is stable is true for a repository without a composer json', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => null]);

    $minimumStabilityChecker = $this->application()->make(MinimumStabilityChecker::class);
    $isStable = $minimumStabilityChecker->isStable($repository);

    expect($isStable)
        ->toBeTrue();
});

test('is applicable is true for a repository with a collected composer json', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create(['repository_id' => $repository->id]);

    $minimumStabilityChecker = $this->application()->make(MinimumStabilityChecker::class);
    $isApplicable = $minimumStabilityChecker->isApplicable($repository);

    expect($isApplicable)
        ->toBeTrue();
});

test('is applicable is false for a repository without a composer json', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => null]);

    $minimumStabilityChecker = $this->application()->make(MinimumStabilityChecker::class);
    $isApplicable = $minimumStabilityChecker->isApplicable($repository);

    expect($isApplicable)
        ->toBeFalse();
});

test('is applicable is false for a composer json that is not collected yet', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);

    $minimumStabilityChecker = $this->application()->make(MinimumStabilityChecker::class);
    $isApplicable = $minimumStabilityChecker->isApplicable($repository);

    expect($isApplicable)
        ->toBeFalse();
});
