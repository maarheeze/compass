<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collections;

use Illuminate\Database\Eloquent\Collection;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorState;
use Maarheeze\Compass\Models\ServerMonitor;

/**
 * @extends Collection<array-key, ServerMonitor>
 */
class ServerMonitorCollection extends Collection
{
    public function hasMonitorInState(ServerMonitorState $serverMonitorState): bool
    {
        return $this->contains(static function (ServerMonitor $serverMonitor) use ($serverMonitorState): bool {
            return $serverMonitor->state === $serverMonitorState;
        });
    }
}
