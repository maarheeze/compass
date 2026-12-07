<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collections;

use Illuminate\Support\Collection;
use Maarheeze\Compass\Collector\ServerMonitors\CollectedServerMonitor;

/**
 * @extends Collection<int, CollectedServerMonitor>
 */
class CollectedServerMonitorCollection extends Collection
{
    /**
     * @return Collection<int, string>
     */
    public function externalIds(): Collection
    {
        return $this->toBase()->map(static function (CollectedServerMonitor $collectedServerMonitor): string {
            return $collectedServerMonitor->externalId;
        });
    }
}
