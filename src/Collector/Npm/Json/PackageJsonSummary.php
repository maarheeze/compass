<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Npm\Json;

use Maarheeze\Compass\Collections\PackageJsonPackageCollection;

readonly class PackageJsonSummary
{
    public function __construct(
        public PackageJsonPackageCollection $packages,
    ) {
    }
}
