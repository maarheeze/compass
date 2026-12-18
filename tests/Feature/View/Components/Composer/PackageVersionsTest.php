<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\PackageVersionCountCollection;
use Maarheeze\Compass\View\Components\Composer\PackageVersions;

test('render renders the package versions view', function (): void {
    $packageVersions = $this->application()->make(PackageVersions::class, [
        'packageNames' => [sprintf('%s/%s', fake()->slug(), fake()->slug())],
        'packageVersionCounts' => new PackageVersionCountCollection(),
    ]);

    expect($packageVersions->render()->name())
        ->toBe('compass::components.composer.package-versions');
});

test('should render with package names', function (): void {
    $packageVersions = $this->application()->make(PackageVersions::class, [
        'packageNames' => [sprintf('%s/%s', fake()->slug(), fake()->slug())],
        'packageVersionCounts' => new PackageVersionCountCollection(),
    ]);

    expect($packageVersions->shouldRender())
        ->toBeTrue();
});

test('should not render without package names', function (): void {
    $packageVersions = $this->application()->make(PackageVersions::class, [
        'packageNames' => [],
        'packageVersionCounts' => new PackageVersionCountCollection(),
    ]);

    expect($packageVersions->shouldRender())
        ->toBeFalse();
});
