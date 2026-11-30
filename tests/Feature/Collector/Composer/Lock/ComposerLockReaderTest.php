<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\ComposerLockPackageCollection;
use Maarheeze\Compass\Collector\Composer\Lock\ComposerLockReader;
use Maarheeze\Compass\Collector\Composer\PackageSection;
use Maarheeze\Compass\Models\ComposerLockPackage;

test('php constraint is the php version of the platform', function (): void {
    $phpConstraint = fake()->numerify('^#.#');

    $composerLockReader = $this->application()->make(ComposerLockReader::class);
    $composerLockSummary = $composerLockReader->read(json_encode([
        'packages' => [],
        'packages-dev' => [],
        'platform' => [
            'php' => $phpConstraint,
        ],
    ], JSON_THROW_ON_ERROR));

    expect($composerLockSummary->phpConstraint)
        ->toBe($phpConstraint);
});

test('php constraint is null when the platform has no php version', function (): void {
    $composerLockReader = $this->application()->make(ComposerLockReader::class);
    $composerLockSummary = $composerLockReader->read(json_encode([
        'packages' => [],
        'packages-dev' => [],
        'platform' => [],
    ], JSON_THROW_ON_ERROR));

    expect($composerLockSummary->phpConstraint)
        ->toBeNull();
});

test('locked packages are the packages and dev packages with their section', function (): void {
    $productionPackage = new ComposerLockPackage([
        'name' => sprintf('%s/%s', fake()->slug(), fake()->slug()),
        'version' => fake()->numerify('v#.#.#'),
        'section' => PackageSection::PRODUCTION,
    ]);
    $developmentPackage = new ComposerLockPackage([
        'name' => sprintf('%s/%s', fake()->slug(), fake()->slug()),
        'version' => fake()->numerify('v#.#.#'),
        'section' => PackageSection::DEVELOPMENT,
    ]);

    $composerLockReader = $this->application()->make(ComposerLockReader::class);
    $composerLockSummary = $composerLockReader->read(json_encode([
        'packages' => [
            [
                'name' => $productionPackage->name,
                'version' => $productionPackage->version,
            ],
        ],
        'packages-dev' => [
            [
                'name' => $developmentPackage->name,
                'version' => $developmentPackage->version,
            ],
        ],
        'platform' => [],
    ], JSON_THROW_ON_ERROR));

    expect($composerLockSummary->lockedPackages)
        ->toEqual(new ComposerLockPackageCollection([$productionPackage, $developmentPackage]));
});
