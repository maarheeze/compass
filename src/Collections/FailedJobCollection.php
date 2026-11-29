<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collections;

use Illuminate\Support\Collection;
use Maarheeze\Compass\Queue\FailedJob;

/**
 * @extends Collection<int, FailedJob>
 */
class FailedJobCollection extends Collection
{
}
