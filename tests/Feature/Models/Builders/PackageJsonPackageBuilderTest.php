<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\PackageSection;
use Maarheeze\Compass\Models\PackageJsonPackage;

test('named keeps a package with the name', function (): void {
    $requiredPackage = PackageJsonPackage::factory()->create();

    $requiredPackagesNamed = PackageJsonPackage::query()
        ->named($requiredPackage->name)
        ->get();

    expect($requiredPackagesNamed->sole()->is($requiredPackage))
        ->toBeTrue();
});

test('named leaves out a package with another name', function (): void {
    PackageJsonPackage::factory()->create(['name' => fake()->unique()->slug()]);

    $requiredPackagesNamed = PackageJsonPackage::query()
        ->named(fake()->unique()->slug())
        ->get();

    expect($requiredPackagesNamed)
        ->toBeEmpty();
});

test('development keeps a development package', function (): void {
    $developmentPackage = PackageJsonPackage::factory()->create(['section' => PackageSection::DEVELOPMENT]);

    $developmentPackages = PackageJsonPackage::query()
        ->development()
        ->get();

    expect($developmentPackages->sole()->is($developmentPackage))
        ->toBeTrue();
});

test('development leaves out a production package', function (): void {
    PackageJsonPackage::factory()->create(['section' => PackageSection::PRODUCTION]);

    $developmentPackages = PackageJsonPackage::query()
        ->development()
        ->get();

    expect($developmentPackages)
        ->toBeEmpty();
});

test('listed is the packages ordered by name', function (): void {
    $laterRequiredPackage = PackageJsonPackage::factory()->create(['name' => sprintf('b%s', fake()->slug())]);
    $earlierRequiredPackage = PackageJsonPackage::factory()->create(['name' => sprintf('a%s', fake()->slug())]);

    $listedRequiredPackages = PackageJsonPackage::query()->listed();

    expect($listedRequiredPackages->modelKeys())
        ->toEqual([$earlierRequiredPackage->getKey(), $laterRequiredPackage->getKey()]);
});

test('of repository keeps only the packages of the repository', function (): void {
    $requiredPackage = PackageJsonPackage::factory()->create();
    PackageJsonPackage::factory()->create();

    $requiredPackagesOfRepository = PackageJsonPackage::query()
        ->ofRepository($requiredPackage->packageJson->repository)
        ->get();

    expect($requiredPackagesOfRepository->sole()->is($requiredPackage))
        ->toBeTrue();
});

test('production keeps a production package', function (): void {
    $productionPackage = PackageJsonPackage::factory()->create(['section' => PackageSection::PRODUCTION]);

    $productionPackages = PackageJsonPackage::query()
        ->production()
        ->get();

    expect($productionPackages->sole()->is($productionPackage))
        ->toBeTrue();
});

test('production leaves out a development package', function (): void {
    PackageJsonPackage::factory()->create(['section' => PackageSection::DEVELOPMENT]);

    $productionPackages = PackageJsonPackage::query()
        ->production()
        ->get();

    expect($productionPackages)
        ->toBeEmpty();
});
