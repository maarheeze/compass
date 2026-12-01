<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\PackageJsonPackageCollection;
use Maarheeze\Compass\Collector\Npm\Json\PackageJsonSummary;

test('package json summary holds the packages it is given', function (): void {
    $packages = new PackageJsonPackageCollection();

    $packageJsonSummary = new PackageJsonSummary($packages);

    expect($packageJsonSummary->packages)
        ->toBe($packages);
});
