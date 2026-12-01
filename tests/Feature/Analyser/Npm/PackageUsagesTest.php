<?php

declare(strict_types=1);

use Maarheeze\Compass\Analyser\Npm\PackageUsages;
use Maarheeze\Compass\Collections\PackageJsonPackageCollection;

test('package usages hold the named packages they are given', function (): void {
    $namedPackages = new PackageJsonPackageCollection();

    $packageUsages = new PackageUsages($namedPackages);

    expect($packageUsages->namedPackages)
        ->toBe($namedPackages);
});
