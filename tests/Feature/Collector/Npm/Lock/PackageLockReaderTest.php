<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\PackageLockPackageCollection;
use Maarheeze\Compass\Collector\Npm\Lock\PackageLockReader;
use Maarheeze\Compass\Collector\PackageSection;
use Maarheeze\Compass\Models\PackageLockPackage;

test('locked packages are the top level packages with their section', function (): void {
    $productionPackage = new PackageLockPackage([
        'name' => fake()->unique()->slug(),
        'version' => fake()->semver(),
        'section' => PackageSection::PRODUCTION,
    ]);
    $developmentPackage = new PackageLockPackage([
        'name' => fake()->unique()->slug(),
        'version' => fake()->semver(),
        'section' => PackageSection::DEVELOPMENT,
    ]);

    $packageLockReader = $this->application()->make(PackageLockReader::class);
    $packageLockSummary = $packageLockReader->read(json_encode([
        'lockfileVersion' => fake()->randomElement([2, 3]),
        'packages' => [
            sprintf('node_modules/%s', $productionPackage->name) => [
                'version' => $productionPackage->version,
            ],
            sprintf('node_modules/%s', $developmentPackage->name) => [
                'version' => $developmentPackage->version,
                'dev' => true,
            ],
        ],
    ], JSON_THROW_ON_ERROR));

    expect($packageLockSummary->lockedPackages)
        ->toEqual(new PackageLockPackageCollection([$productionPackage, $developmentPackage]));
});

test('locked packages keep the scope of a scoped package', function (): void {
    $packageName = sprintf('@%s/%s', fake()->slug(), fake()->slug());

    $packageLockReader = $this->application()->make(PackageLockReader::class);
    $packageLockSummary = $packageLockReader->read(json_encode([
        'lockfileVersion' => fake()->randomElement([2, 3]),
        'packages' => [
            sprintf('node_modules/%s', $packageName) => [
                'version' => fake()->semver(),
            ],
        ],
    ], JSON_THROW_ON_ERROR));

    expect($packageLockSummary->lockedPackages->sole()->name)
        ->toBe($packageName);
});

test('locked packages leave out the root package', function (): void {
    $packageLockReader = $this->application()->make(PackageLockReader::class);
    $packageLockSummary = $packageLockReader->read(json_encode([
        'lockfileVersion' => fake()->randomElement([2, 3]),
        'packages' => [
            '' => [
                'name' => fake()->slug(),
                'version' => fake()->semver(),
            ],
        ],
    ], JSON_THROW_ON_ERROR));

    expect($packageLockSummary->lockedPackages)
        ->toBeEmpty();
});

test('locked packages leave out a nested copy', function (): void {
    $packageLockReader = $this->application()->make(PackageLockReader::class);
    $packageLockSummary = $packageLockReader->read(json_encode([
        'lockfileVersion' => fake()->randomElement([2, 3]),
        'packages' => [
            sprintf('node_modules/%s/node_modules/%s', fake()->slug(), fake()->slug()) => [
                'version' => fake()->semver(),
            ],
        ],
    ], JSON_THROW_ON_ERROR));

    expect($packageLockSummary->lockedPackages)
        ->toBeEmpty();
});

test('locked packages leave out a workspace folder', function (): void {
    $packageLockReader = $this->application()->make(PackageLockReader::class);
    $packageLockSummary = $packageLockReader->read(json_encode([
        'lockfileVersion' => fake()->randomElement([2, 3]),
        'packages' => [
            sprintf('packages/%s', fake()->slug()) => [
                'version' => fake()->semver(),
            ],
        ],
    ], JSON_THROW_ON_ERROR));

    expect($packageLockSummary->lockedPackages)
        ->toBeEmpty();
});

test('locked packages leave out a linked package', function (): void {
    $packageLockReader = $this->application()->make(PackageLockReader::class);
    $packageLockSummary = $packageLockReader->read(json_encode([
        'lockfileVersion' => fake()->randomElement([2, 3]),
        'packages' => [
            sprintf('node_modules/%s', fake()->slug()) => [
                'resolved' => sprintf('packages/%s', fake()->slug()),
                'link' => true,
            ],
        ],
    ], JSON_THROW_ON_ERROR));

    expect($packageLockSummary->lockedPackages)
        ->toBeEmpty();
});

test('locked packages are empty for a lock file of version 1', function (): void {
    $packageLockReader = $this->application()->make(PackageLockReader::class);
    $packageLockSummary = $packageLockReader->read(json_encode([
        'lockfileVersion' => 1,
        'dependencies' => [
            fake()->slug() => [
                'version' => fake()->semver(),
            ],
        ],
    ], JSON_THROW_ON_ERROR));

    expect($packageLockSummary->lockedPackages)
        ->toBeEmpty();
});
