<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collections;

use Illuminate\Support\Collection;
use Maarheeze\Compass\Collector\ServerMonitors\ConfiguredServerMonitor;

/**
 * @extends Collection<int, ConfiguredServerMonitor>
 */
class ConfiguredServerMonitorCollection extends Collection
{
}
