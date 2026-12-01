<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collections;

use Illuminate\Database\Eloquent\Collection;
use Maarheeze\Compass\Models\PackageJsonPackage;

/**
 * @extends Collection<array-key, PackageJsonPackage>
 */
class PackageJsonPackageCollection extends Collection
{
}
