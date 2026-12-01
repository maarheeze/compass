<?php

declare(strict_types=1);

use Maarheeze\Compass\Analyser\Npm\NpmWarning;
use Maarheeze\Compass\Analyser\Npm\NpmWarningDetector;
use Maarheeze\Compass\Models\PackageJson;
use Maarheeze\Compass\Models\Repository;

test('detect finds nothing for a repository without a package json', function (): void {
    $repository = Repository::factory()->create([
        'package_json_version' => null,
        'package_lock_version' => null,
    ]);

    $npmWarningDetector = $this->application()->make(NpmWarningDetector::class);
    $npmWarning = $npmWarningDetector->detect($repository);

    expect($npmWarning)
        ->toBeNull();
});

test('detect finds nothing for a package json that is not collected yet', function (): void {
    $repository = Repository::factory()->create([
        'package_json_version' => fake()->sha1(),
        'package_lock_version' => null,
    ]);

    $npmWarningDetector = $this->application()->make(NpmWarningDetector::class);
    $npmWarning = $npmWarningDetector->detect($repository);

    expect($npmWarning)
        ->toBeNull();
});

test('detect finds a package json without a package lock', function (): void {
    $repository = Repository::factory()->create([
        'package_json_version' => fake()->sha1(),
        'package_lock_version' => null,
    ]);
    PackageJson::factory()->create(['repository_id' => $repository->id]);

    $npmWarningDetector = $this->application()->make(NpmWarningDetector::class);
    $npmWarning = $npmWarningDetector->detect($repository);

    expect($npmWarning)
        ->toBe(NpmWarning::WITHOUT_LOCK);
});

test('detect finds nothing for a package json with a package lock', function (): void {
    $repository = Repository::factory()->create([
        'package_json_version' => fake()->sha1(),
        'package_lock_version' => fake()->sha1(),
    ]);
    PackageJson::factory()->create(['repository_id' => $repository->id]);

    $npmWarningDetector = $this->application()->make(NpmWarningDetector::class);
    $npmWarning = $npmWarningDetector->detect($repository);

    expect($npmWarning)
        ->toBeNull();
});

test('is applicable is false for a repository without a package json', function (NpmWarning $npmWarning): void {
    $repository = Repository::factory()->create(['package_json_version' => null]);

    $npmWarningDetector = $this->application()->make(NpmWarningDetector::class);
    $isApplicable = $npmWarningDetector->isApplicable($repository, $npmWarning);

    expect($isApplicable)
        ->toBeFalse();
})->with(NpmWarning::cases());

test('is applicable is false for a package json that is not collected yet', function (NpmWarning $npmWarning): void {
    $repository = Repository::factory()->create(['package_json_version' => fake()->sha1()]);

    $npmWarningDetector = $this->application()->make(NpmWarningDetector::class);
    $isApplicable = $npmWarningDetector->isApplicable($repository, $npmWarning);

    expect($isApplicable)
        ->toBeFalse();
})->with(NpmWarning::cases());

test('is applicable is true for a repository with a package json', function (NpmWarning $npmWarning): void {
    $repository = Repository::factory()->create(['package_json_version' => fake()->sha1()]);
    PackageJson::factory()->create(['repository_id' => $repository->id]);

    $npmWarningDetector = $this->application()->make(NpmWarningDetector::class);
    $isApplicable = $npmWarningDetector->isApplicable($repository, $npmWarning);

    expect($isApplicable)
        ->toBeTrue();
})->with(NpmWarning::cases());
