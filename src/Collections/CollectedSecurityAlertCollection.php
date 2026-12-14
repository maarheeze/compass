<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collections;

use Illuminate\Support\Collection;
use Maarheeze\Compass\Collector\SecurityAlerts\CollectedSecurityAlert;

/**
 * @extends Collection<int, CollectedSecurityAlert>
 */
class CollectedSecurityAlertCollection extends Collection
{
    /**
     * @return Collection<int, string>
     */
    public function externalReferences(): Collection
    {
        return $this->toBase()->map(
            static function (CollectedSecurityAlert $collectedSecurityAlert): string {
                return $collectedSecurityAlert->externalReference;
            },
        );
    }

    /**
     * @return Collection<int, string>
     */
    public function repositoryLookupKeys(): Collection
    {
        return $this->toBase()->map(
            static function (CollectedSecurityAlert $collectedSecurityAlert): string {
                return $collectedSecurityAlert->repositoryLookupKey;
            },
        );
    }
}
