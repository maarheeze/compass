<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Analyser\Npm;

use Maarheeze\Compass\Collections\PackageJsonPackageCollection;
use Maarheeze\Compass\Collections\PackageLockPackageCollection;

readonly class PackageUsages
{
    public function __construct(
        public PackageLockPackageCollection $lockedPackages,
        public PackageJsonPackageCollection $namedPackages,
    ) {
    }
}
