<?php

declare(strict_types=1);

use Maarheeze\Compass\Analyser\Dependabot\DependabotCoverageChecker;
use Maarheeze\Compass\Analyser\Dependabot\PackageEcosystem;
use Maarheeze\Compass\Models\ComposerJson;
use Maarheeze\Compass\Models\DependabotYml;
use Maarheeze\Compass\Models\Repository;

test('is uncovered is true for composer in a project without a dependabot yml', function (): void {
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
        'composer_json_version' => fake()->sha1(),
        'composer_lock_version' => fake()->sha1(),
        'source' => $source,
    ]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => 'project',
    ]);

    $dependabotCoverageChecker = $this->application()->make(DependabotCoverageChecker::class);
    $isUncovered = $dependabotCoverageChecker->isUncovered($repository, PackageEcosystem::COMPOSER);

    expect($isUncovered)
        ->toBeTrue();
});

test('is uncovered is true for composer in a project whose dependabot yml leaves it out', function (): void {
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
        'composer_json_version' => fake()->sha1(),
        'composer_lock_version' => fake()->sha1(),
        'source' => $source,
    ]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => 'project',
    ]);
    DependabotYml::factory()->create([
        'repository_id' => $repository->id,
        'package_ecosystems' => ['npm'],
    ]);

    $dependabotCoverageChecker = $this->application()->make(DependabotCoverageChecker::class);
    $isUncovered = $dependabotCoverageChecker->isUncovered($repository, PackageEcosystem::COMPOSER);

    expect($isUncovered)
        ->toBeTrue();
});

test('is uncovered is false for composer in a project whose dependabot yml lists it', function (): void {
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
        'composer_json_version' => fake()->sha1(),
        'composer_lock_version' => fake()->sha1(),
        'source' => $source,
    ]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => 'project',
    ]);
    DependabotYml::factory()->create([
        'repository_id' => $repository->id,
        'package_ecosystems' => ['composer'],
    ]);

    $dependabotCoverageChecker = $this->application()->make(DependabotCoverageChecker::class);
    $isUncovered = $dependabotCoverageChecker->isUncovered($repository, PackageEcosystem::COMPOSER);

    expect($isUncovered)
        ->toBeFalse();
});

test('is uncovered is false for composer in a repository that is not a project', function (): void {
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
        'composer_json_version' => fake()->sha1(),
        'source' => $source,
    ]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => 'library',
    ]);

    $dependabotCoverageChecker = $this->application()->make(DependabotCoverageChecker::class);
    $isUncovered = $dependabotCoverageChecker->isUncovered($repository, PackageEcosystem::COMPOSER);

    expect($isUncovered)
        ->toBeFalse();
});

test('is uncovered is true for npm in a repository with a package lock and without a dependabot yml', function (): void {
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

    $dependabotCoverageChecker = $this->application()->make(DependabotCoverageChecker::class);
    $isUncovered = $dependabotCoverageChecker->isUncovered($repository, PackageEcosystem::NPM);

    expect($isUncovered)
        ->toBeTrue();
});

test('is uncovered is false for npm in a repository whose dependabot yml lists it', function (): void {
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
        'package_ecosystems' => ['npm'],
    ]);

    $dependabotCoverageChecker = $this->application()->make(DependabotCoverageChecker::class);
    $isUncovered = $dependabotCoverageChecker->isUncovered($repository, PackageEcosystem::NPM);

    expect($isUncovered)
        ->toBeFalse();
});

test('is uncovered is false for npm in a repository without a package lock', function (): void {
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
        'package_lock_version' => null,
        'source' => $source,
    ]);

    $dependabotCoverageChecker = $this->application()->make(DependabotCoverageChecker::class);
    $isUncovered = $dependabotCoverageChecker->isUncovered($repository, PackageEcosystem::NPM);

    expect($isUncovered)
        ->toBeFalse();
});

test('is uncovered is false for a repository whose source has no dependabot files collector', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => fake()->randomElement(['forge', fake()->slug()]),
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
            'server_pattern' => '/.*/',
        ],
    ]);
    $repository = Repository::factory()->create([
        'composer_json_version' => fake()->sha1(),
        'composer_lock_version' => fake()->sha1(),
        'source' => $source,
    ]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => 'project',
    ]);

    $dependabotCoverageChecker = $this->application()->make(DependabotCoverageChecker::class);
    $isUncovered = $dependabotCoverageChecker->isUncovered($repository, PackageEcosystem::COMPOSER);

    expect($isUncovered)
        ->toBeFalse();
});

test('is required is true for composer in a project', function (): void {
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
        'composer_json_version' => fake()->sha1(),
        'composer_lock_version' => fake()->sha1(),
        'source' => $source,
    ]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => 'project',
    ]);

    $dependabotCoverageChecker = $this->application()->make(DependabotCoverageChecker::class);
    $isRequired = $dependabotCoverageChecker->isRequired($repository, PackageEcosystem::COMPOSER);

    expect($isRequired)
        ->toBeTrue();
});

test('is required is false for composer in a repository that is not a project', function (): void {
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
        'composer_json_version' => fake()->sha1(),
        'source' => $source,
    ]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => 'library',
    ]);

    $dependabotCoverageChecker = $this->application()->make(DependabotCoverageChecker::class);
    $isRequired = $dependabotCoverageChecker->isRequired($repository, PackageEcosystem::COMPOSER);

    expect($isRequired)
        ->toBeFalse();
});

test('is required is false for composer in a project without a composer lock', function (): void {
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
        'composer_json_version' => fake()->sha1(),
        'composer_lock_version' => null,
        'source' => $source,
    ]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => 'project',
    ]);

    $dependabotCoverageChecker = $this->application()->make(DependabotCoverageChecker::class);
    $isRequired = $dependabotCoverageChecker->isRequired($repository, PackageEcosystem::COMPOSER);

    expect($isRequired)
        ->toBeFalse();
});

test('is required is true for npm in a repository with a package lock', function (): void {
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

    $dependabotCoverageChecker = $this->application()->make(DependabotCoverageChecker::class);
    $isRequired = $dependabotCoverageChecker->isRequired($repository, PackageEcosystem::NPM);

    expect($isRequired)
        ->toBeTrue();
});

test('is required is false for npm in a repository without a package lock', function (): void {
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
        'package_lock_version' => null,
        'source' => $source,
    ]);

    $dependabotCoverageChecker = $this->application()->make(DependabotCoverageChecker::class);
    $isRequired = $dependabotCoverageChecker->isRequired($repository, PackageEcosystem::NPM);

    expect($isRequired)
        ->toBeFalse();
});

test('is required is false for a repository whose source has no dependabot files collector', function (): void {
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => [
            'driver' => fake()->randomElement(['forge', fake()->slug()]),
            'organisation' => fake()->slug(),
            'token' => fake()->sha1(),
            'requests_per_minute' => fake()->numberBetween(10, 100),
            'server_pattern' => '/.*/',
        ],
    ]);
    $repository = Repository::factory()->create([
        'composer_json_version' => fake()->sha1(),
        'composer_lock_version' => fake()->sha1(),
        'source' => $source,
    ]);
    ComposerJson::factory()->create([
        'repository_id' => $repository->id,
        'type' => 'project',
    ]);

    $dependabotCoverageChecker = $this->application()->make(DependabotCoverageChecker::class);
    $isRequired = $dependabotCoverageChecker->isRequired($repository, PackageEcosystem::COMPOSER);

    expect($isRequired)
        ->toBeFalse();
});
