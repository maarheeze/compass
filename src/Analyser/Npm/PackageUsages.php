<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Analyser\Npm;

use Maarheeze\Compass\Collections\PackageJsonPackageCollection;

readonly class PackageUsages
{
    public function __construct(
        public PackageJsonPackageCollection $namedPackages,
    ) {
    }
}
