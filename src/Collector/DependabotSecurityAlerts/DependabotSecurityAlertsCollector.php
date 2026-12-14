<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\DependabotSecurityAlerts;

use Generator;
use Maarheeze\Compass\Collections\CollectedDependabotSecurityAlertCollection;
use Maarheeze\Compass\Collector\CollectingFailed;
use Maarheeze\Compass\Collector\RequestBudgetExhausted;

interface DependabotSecurityAlertsCollector
{
    /**
     * @return Generator<int, CollectedDependabotSecurityAlertCollection>
     *
     * @throws CollectingFailed
     * @throws RequestBudgetExhausted
     */
    public function dependabotSecurityAlerts(): Generator;
}
