<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collections;

use Illuminate\Database\Eloquent\Collection;
use Maarheeze\Compass\Models\Deployment;

/**
 * @extends Collection<array-key, Deployment>
 */
class DeploymentCollection extends Collection
{
}
