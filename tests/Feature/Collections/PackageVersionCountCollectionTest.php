<?php

declare(strict_types=1);

use Maarheeze\Compass\Analyser\Composer\PackageVersionCount;
use Maarheeze\Compass\Collections\PackageVersionCountCollection;

test('of package is the version counts of the package, lowest version first', function (): void {
    $packageName = sprintf('%s/%s', fake()->slug(), fake()->slug());
    $packageVersionCounts = new PackageVersionCountCollection([
        new PackageVersionCount($packageName, 'v1.13.0', 2),
        new PackageVersionCount($packageName, 'v2.0.0', 1),
        new PackageVersionCount($packageName, 'v1.2.0', 1),
    ]);

    $versionCountsOfPackage = $packageVersionCounts->ofPackage($packageName);

    expect($versionCountsOfPackage->all())
        ->toEqual([
            new PackageVersionCount($packageName, 'v1.2.0', 1),
            new PackageVersionCount($packageName, 'v1.13.0', 2),
            new PackageVersionCount($packageName, 'v2.0.0', 1),
        ]);
});

test('of package orders a version with a v prefix by its number', function (): void {
    $packageName = sprintf('%s/%s', fake()->slug(), fake()->slug());
    $packageVersionCounts = new PackageVersionCountCollection([
        new PackageVersionCount($packageName, 'v1.10.0', 1),
        new PackageVersionCount($packageName, '1.2.0', 1),
    ]);

    $versionCountsOfPackage = $packageVersionCounts->ofPackage($packageName);

    expect($versionCountsOfPackage->all())
        ->toEqual([
            new PackageVersionCount($packageName, '1.2.0', 1),
            new PackageVersionCount($packageName, 'v1.10.0', 1),
        ]);
});

test('of package leaves out the version counts of another package', function (): void {
    $packageVersionCounts = new PackageVersionCountCollection([
        new PackageVersionCount(sprintf('%s/%s', fake()->slug(), fake()->slug()), fake()->numerify('v#.#.#'), fake()->numberBetween(1, 5)),
    ]);

    $versionCountsOfPackage = $packageVersionCounts->ofPackage(sprintf('%s/%s', fake()->slug(), fake()->slug()));

    expect($versionCountsOfPackage)
        ->toBeEmpty();
});
