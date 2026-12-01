<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\PackageLockPackageCollection;
use Maarheeze\Compass\Collector\Npm\Lock\PackageLockSummary;

test('package lock summary holds the locked packages it is given', function (): void {
    $lockedPackages = new PackageLockPackageCollection();

    $packageLockSummary = new PackageLockSummary($lockedPackages);

    expect($packageLockSummary->lockedPackages)
        ->toBe($lockedPackages);
});
