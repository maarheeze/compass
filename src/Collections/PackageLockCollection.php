<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collections;

use Illuminate\Database\Eloquent\Collection;
use Maarheeze\Compass\Models\PackageLock;

/**
 * @extends Collection<array-key, PackageLock>
 */
class PackageLockCollection extends Collection
{
}
