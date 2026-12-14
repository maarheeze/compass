<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\DependabotSecurityAlerts;

use Carbon\CarbonImmutable;

readonly class CollectedDependabotSecurityAlert
{
    public function __construct(
        public string $repositoryLookupKey,
        public string $externalReference,
        public DependabotSecurityAlertSeverity $severity,
        public string $packageName,
        public string $ecosystem,
        public string $summary,
        public string $sourceUrl,
        public CarbonImmutable $openedAt,
    ) {
    }
}
