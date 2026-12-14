<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collections;

use Illuminate\Support\Collection;
use Maarheeze\Compass\Collector\DependabotSecurityAlerts\CollectedDependabotSecurityAlert;

/**
 * @extends Collection<int, CollectedDependabotSecurityAlert>
 */
class CollectedDependabotSecurityAlertCollection extends Collection
{
    /**
     * @return Collection<int, string>
     */
    public function externalReferences(): Collection
    {
        return $this->toBase()->map(
            static function (CollectedDependabotSecurityAlert $collectedDependabotSecurityAlert): string {
                return $collectedDependabotSecurityAlert->externalReference;
            },
        );
    }

    /**
     * @return Collection<int, string>
     */
    public function repositoryLookupKeys(): Collection
    {
        return $this->toBase()->map(
            static function (CollectedDependabotSecurityAlert $collectedDependabotSecurityAlert): string {
                return $collectedDependabotSecurityAlert->repositoryLookupKey;
            },
        );
    }
}
