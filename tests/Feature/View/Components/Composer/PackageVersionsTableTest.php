<?php

declare(strict_types=1);

use Maarheeze\Compass\Analyser\Composer\PackageVersionCount;
use Maarheeze\Compass\Collections\PackageVersionCountCollection;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\View\Components\Composer\PackageVersionsTable;

test('render renders the package versions table view', function (): void {
    $packageVersionsTable = $this->application()->make(PackageVersionsTable::class, [
        'packageName' => sprintf('%s/%s', fake()->slug(), fake()->slug()),
        'packageVersionCounts' => new PackageVersionCountCollection(),
    ]);

    expect($packageVersionsTable->render()->name())
        ->toBe('compass::components.composer.package-versions-table');
});

test('url is the compass page of the package', function (): void {
    $packageName = sprintf('%s/%s', fake()->slug(), fake()->slug());

    $packageVersionsTable = $this->application()->make(PackageVersionsTable::class, [
        'packageName' => $packageName,
        'packageVersionCounts' => new PackageVersionCountCollection(),
    ]);

    expect($packageVersionsTable->url)
        ->toBe(route(RouteName::COMPOSER_PACKAGE, $packageName));
});

test('version counts are the version counts of the package', function (): void {
    $packageName = sprintf('%s/%s', fake()->slug(), fake()->slug());
    $packageVersionCount = new PackageVersionCount($packageName, fake()->numerify('v#.#.#'), fake()->numberBetween(1, 5));

    $packageVersionsTable = $this->application()->make(PackageVersionsTable::class, [
        'packageName' => $packageName,
        'packageVersionCounts' => new PackageVersionCountCollection([
            $packageVersionCount,
            new PackageVersionCount(sprintf('%s/%s', fake()->slug(), fake()->slug()), fake()->numerify('v#.#.#'), fake()->numberBetween(1, 5)),
        ]),
    ]);

    expect($packageVersionsTable->versionCounts->all())
        ->toEqual([$packageVersionCount]);
});
