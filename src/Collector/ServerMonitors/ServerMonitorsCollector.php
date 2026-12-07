<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\ServerMonitors;

use Maarheeze\Compass\Collections\CollectedServerMonitorCollection;
use Maarheeze\Compass\Collector\CollectingFailed;
use Maarheeze\Compass\Collector\RequestBudgetExhausted;
use Maarheeze\Compass\Models\Server;

interface ServerMonitorsCollector
{
    /**
     * @throws CollectingFailed
     * @throws RequestBudgetExhausted
     */
    public function serverMonitors(Server $server): CollectedServerMonitorCollection;
}
