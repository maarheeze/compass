<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collections;

use Illuminate\Database\Eloquent\Collection;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorState;
use Maarheeze\Compass\Models\RequiredServerMonitor;
use Maarheeze\Compass\Models\ServerMonitor;

/**
 * @extends Collection<array-key, ServerMonitor>
 */
class ServerMonitorCollection extends Collection
{
    public function hasMonitorMatching(RequiredServerMonitor $requiredServerMonitor): bool
    {
        return $this->contains(static function (ServerMonitor $serverMonitor) use ($requiredServerMonitor): bool {
            return $serverMonitor->type === $requiredServerMonitor->type
                && $serverMonitor->operator === $requiredServerMonitor->operator
                && $serverMonitor->threshold === $requiredServerMonitor->threshold;
        });
    }

    public function hasMonitorInState(ServerMonitorState $serverMonitorState): bool
    {
        return $this->contains(static function (ServerMonitor $serverMonitor) use ($serverMonitorState): bool {
            return $serverMonitor->state === $serverMonitorState;
        });
    }
}
