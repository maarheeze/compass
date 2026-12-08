<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\SiteReports;

use Carbon\CarbonImmutable;

readonly class CollectedLastLoggedAt
{
    public function __construct(
        public ?CarbonImmutable $critical,
        public ?CarbonImmutable $notice,
        public ?CarbonImmutable $warning,
    ) {
    }
}
