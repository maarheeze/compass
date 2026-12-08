<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\DependabotSecurityUpdates;

use Maarheeze\Compass\Collector\CollectingFailed;
use Maarheeze\Compass\Collector\RequestBudgetExhausted;

interface DependabotSecurityUpdatesCollector
{
    /**
     * @throws CollectingFailed
     * @throws RequestBudgetExhausted
     */
    public function dependabotSecurityUpdates(string $repositoryName): CollectedDependabotSecurityUpdates;
}
