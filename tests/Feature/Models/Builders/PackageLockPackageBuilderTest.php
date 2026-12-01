<?php

declare(strict_types=1);

use Maarheeze\Compass\Models\PackageLockPackage;

test('named keeps a package with the name', function (): void {
    $lockedPackage = PackageLockPackage::factory()->create();

    $lockedPackagesNamed = PackageLockPackage::query()
        ->named($lockedPackage->name)
        ->get();

    expect($lockedPackagesNamed->sole()->is($lockedPackage))
        ->toBeTrue();
});

test('named leaves out a package with another name', function (): void {
    PackageLockPackage::factory()->create(['name' => fake()->unique()->slug()]);

    $lockedPackagesNamed = PackageLockPackage::query()
        ->named(fake()->unique()->slug())
        ->get();

    expect($lockedPackagesNamed)
        ->toBeEmpty();
});

test('versioned keeps a package with the version', function (): void {
    $lockedPackage = PackageLockPackage::factory()->create();

    $lockedPackagesVersioned = PackageLockPackage::query()
        ->versioned($lockedPackage->version)
        ->get();

    expect($lockedPackagesVersioned->sole()->is($lockedPackage))
        ->toBeTrue();
});

test('versioned leaves out a package with another version', function (): void {
    PackageLockPackage::factory()->create(['version' => fake()->unique()->semver()]);

    $lockedPackagesVersioned = PackageLockPackage::query()
        ->versioned(fake()->unique()->semver())
        ->get();

    expect($lockedPackagesVersioned)
        ->toBeEmpty();
});

test('listed is the packages ordered by name', function (): void {
    $laterLockedPackage = PackageLockPackage::factory()->create(['name' => sprintf('b%s', fake()->slug())]);
    $earlierLockedPackage = PackageLockPackage::factory()->create(['name' => sprintf('a%s', fake()->slug())]);

    $listedLockedPackages = PackageLockPackage::query()->listed();

    expect($listedLockedPackages->modelKeys())
        ->toEqual([$earlierLockedPackage->getKey(), $laterLockedPackage->getKey()]);
});

test('of repository keeps only the packages of the repository', function (): void {
    $lockedPackage = PackageLockPackage::factory()->create();
    PackageLockPackage::factory()->create();

    $lockedPackagesOfRepository = PackageLockPackage::query()
        ->ofRepository($lockedPackage->packageLock->repository)
        ->get();

    expect($lockedPackagesOfRepository->sole()->is($lockedPackage))
        ->toBeTrue();
});
