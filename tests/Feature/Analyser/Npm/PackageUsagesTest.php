<?php

declare(strict_types=1);

use Maarheeze\Compass\Analyser\Npm\PackageUsages;
use Maarheeze\Compass\Collections\PackageJsonPackageCollection;
use Maarheeze\Compass\Collections\PackageLockPackageCollection;

test('package usages hold the locked packages they are given', function (): void {
    $lockedPackages = new PackageLockPackageCollection();

    $packageUsages = new PackageUsages($lockedPackages, new PackageJsonPackageCollection());

    expect($packageUsages->lockedPackages)
        ->toBe($lockedPackages);
});

test('package usages hold the named packages they are given', function (): void {
    $namedPackages = new PackageJsonPackageCollection();

    $packageUsages = new PackageUsages(new PackageLockPackageCollection(), $namedPackages);

    expect($packageUsages->namedPackages)
        ->toBe($namedPackages);
});
