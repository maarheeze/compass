<?php

declare(strict_types=1);

use Maarheeze\Compass\Analyser\Composer\ComposerWarning;
use Maarheeze\Compass\Analyser\Composer\ComposerWarningDetector;
use Maarheeze\Compass\Models\ComposerJson;
use Maarheeze\Compass\Models\Repository;

test('detect finds nothing for a repository without a composer json', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => null]);

    $composerWarningDetector = $this->application()->make(ComposerWarningDetector::class);
    $composerWarning = $composerWarningDetector->detect($repository);

    expect($composerWarning)
        ->toBeNull();
});

test('detect finds nothing for a composer json that is not collected yet', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);

    $composerWarningDetector = $this->application()->make(ComposerWarningDetector::class);
    $composerWarning = $composerWarningDetector->detect($repository);

    expect($composerWarning)
        ->toBeNull();
});

test('detect finds a missing type', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => null,
    ]);

    $composerWarningDetector = $this->application()->make(ComposerWarningDetector::class);
    $composerWarning = $composerWarningDetector->detect($repository);

    expect($composerWarning)
        ->toBe(ComposerWarning::MISSING_TYPE);
});

test('detect finds a type other than library or project', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => fake()->word(),
    ]);

    $composerWarningDetector = $this->application()->make(ComposerWarningDetector::class);
    $composerWarning = $composerWarningDetector->detect($repository);

    expect($composerWarning)
        ->toBe(ComposerWarning::UNKNOWN_TYPE);
});

test('detect finds a library with a committed composer lock', function (): void {
    $repository = Repository::factory()->create([
        'composer_json_version' => fake()->sha1(),
        'composer_lock_version' => fake()->sha1(),
    ]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => 'library',
    ]);

    $composerWarningDetector = $this->application()->make(ComposerWarningDetector::class);
    $composerWarning = $composerWarningDetector->detect($repository);

    expect($composerWarning)
        ->toBe(ComposerWarning::LIBRARY_WITH_LOCK);
});

test('detect finds nothing for a library without a composer lock', function (): void {
    $repository = Repository::factory()->create([
        'composer_json_version' => fake()->sha1(),
        'composer_lock_version' => null,
    ]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => 'library',
    ]);

    $composerWarningDetector = $this->application()->make(ComposerWarningDetector::class);
    $composerWarning = $composerWarningDetector->detect($repository);

    expect($composerWarning)
        ->toBeNull();
});

test('detect finds a project without a committed composer lock', function (): void {
    $repository = Repository::factory()->create([
        'composer_json_version' => fake()->sha1(),
        'composer_lock_version' => null,
    ]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => 'project',
    ]);

    $composerWarningDetector = $this->application()->make(ComposerWarningDetector::class);
    $composerWarning = $composerWarningDetector->detect($repository);

    expect($composerWarning)
        ->toBe(ComposerWarning::PROJECT_WITHOUT_LOCK);
});

test('detect finds nothing for a project with a composer lock', function (): void {
    $repository = Repository::factory()->create([
        'composer_json_version' => fake()->sha1(),
        'composer_lock_version' => fake()->sha1(),
    ]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => 'project',
    ]);

    $composerWarningDetector = $this->application()->make(ComposerWarningDetector::class);
    $composerWarning = $composerWarningDetector->detect($repository);

    expect($composerWarning)
        ->toBeNull();
});

test('is applicable is false for a repository without a composer json', function (ComposerWarning $composerWarning): void {
    $repository = Repository::factory()->create(['composer_json_version' => null]);

    $composerWarningDetector = $this->application()->make(ComposerWarningDetector::class);
    $isApplicable = $composerWarningDetector->isApplicable($repository, $composerWarning);

    expect($isApplicable)
        ->toBeFalse();
})->with(ComposerWarning::cases());

test('is applicable is false for a composer json that is not collected yet', function (ComposerWarning $composerWarning): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);

    $composerWarningDetector = $this->application()->make(ComposerWarningDetector::class);
    $isApplicable = $composerWarningDetector->isApplicable($repository, $composerWarning);

    expect($isApplicable)
        ->toBeFalse();
})->with(ComposerWarning::cases());

test('is applicable is true for a type warning of a repository with a composer json', function (ComposerWarning $composerWarning): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create(['repository_id' => $repository->id]);

    $composerWarningDetector = $this->application()->make(ComposerWarningDetector::class);
    $isApplicable = $composerWarningDetector->isApplicable($repository, $composerWarning);

    expect($isApplicable)
        ->toBeTrue();
})->with([
    ComposerWarning::MISSING_TYPE,
    ComposerWarning::UNKNOWN_TYPE,
]);

test('is applicable is true for a library with lock in a library', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => 'library',
    ]);

    $composerWarningDetector = $this->application()->make(ComposerWarningDetector::class);
    $isApplicable = $composerWarningDetector->isApplicable($repository, ComposerWarning::LIBRARY_WITH_LOCK);

    expect($isApplicable)
        ->toBeTrue();
});

test('is applicable is false for a library with lock in a repository that is not a library', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => fake()->randomElement(['project', null, fake()->slug()]),
    ]);

    $composerWarningDetector = $this->application()->make(ComposerWarningDetector::class);
    $isApplicable = $composerWarningDetector->isApplicable($repository, ComposerWarning::LIBRARY_WITH_LOCK);

    expect($isApplicable)
        ->toBeFalse();
});

test('is applicable is true for a project without lock in a project', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => 'project',
    ]);

    $composerWarningDetector = $this->application()->make(ComposerWarningDetector::class);
    $isApplicable = $composerWarningDetector->isApplicable($repository, ComposerWarning::PROJECT_WITHOUT_LOCK);

    expect($isApplicable)
        ->toBeTrue();
});

test('is applicable is false for a project without lock in a repository that is not a project', function (): void {
    $repository = Repository::factory()->create(['composer_json_version' => fake()->sha1()]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => fake()->randomElement(['library', null, fake()->slug()]),
    ]);

    $composerWarningDetector = $this->application()->make(ComposerWarningDetector::class);
    $isApplicable = $composerWarningDetector->isApplicable($repository, ComposerWarning::PROJECT_WITHOUT_LOCK);

    expect($isApplicable)
        ->toBeFalse();
});
