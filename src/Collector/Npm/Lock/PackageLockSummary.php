<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Npm\Lock;

use Maarheeze\Compass\Collections\PackageLockPackageCollection;

readonly class PackageLockSummary
{
    public function __construct(
        public PackageLockPackageCollection $lockedPackages,
    ) {
    }
}
