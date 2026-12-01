<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collections;

use Illuminate\Database\Eloquent\Collection;
use Maarheeze\Compass\Models\PackageJson;

/**
 * @extends Collection<array-key, PackageJson>
 */
class PackageJsonCollection extends Collection
{
}
