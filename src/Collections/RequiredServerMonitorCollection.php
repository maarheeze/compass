<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collections;

use Illuminate\Database\Eloquent\Collection;
use Maarheeze\Compass\Models\RequiredServerMonitor;

/**
 * @extends Collection<array-key, RequiredServerMonitor>
 */
class RequiredServerMonitorCollection extends Collection
{
    public function requiredServerMonitorsMissingFrom(ServerMonitorCollection $serverMonitors): self
    {
        return $this
            ->reject(static function (RequiredServerMonitor $requiredServerMonitor) use ($serverMonitors): bool {
                return $serverMonitors->hasMonitorMatching($requiredServerMonitor);
            })
            ->values();
    }
}
