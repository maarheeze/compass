<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\SecurityAlerts;

use Carbon\CarbonImmutable;

readonly class CollectedSecurityAlert
{
    public function __construct(
        public string $repositoryLookupKey,
        public string $externalReference,
        public SecurityAlertSeverity $severity,
        public string $packageName,
        public string $ecosystem,
        public string $summary,
        public string $sourceUrl,
        public CarbonImmutable $openedAt,
    ) {
    }
}
