<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\SecurityAlerts;

use Generator;
use Maarheeze\Compass\Collections\CollectedSecurityAlertCollection;
use Maarheeze\Compass\Collector\CollectingFailed;
use Maarheeze\Compass\Collector\RequestBudgetExhausted;

interface SecurityAlertsCollector
{
    /**
     * @return Generator<int, CollectedSecurityAlertCollection>
     *
     * @throws CollectingFailed
     * @throws RequestBudgetExhausted
     */
    public function securityAlerts(): Generator;
}
