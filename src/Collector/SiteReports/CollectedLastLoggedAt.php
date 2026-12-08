<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\SiteReports;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Models\SiteReport;

readonly class CollectedLastLoggedAt
{
    public function __construct(
        public ?CarbonImmutable $critical,
        public ?CarbonImmutable $notice,
        public ?CarbonImmutable $warning,
    ) {
    }

    public function hasNewLogEntry(AlertLevel $alertLevel, SiteReport $siteReport): bool
    {
        $lastLoggedAt = $this->lastLoggedAt($alertLevel);

        if ($lastLoggedAt === null) {
            return false;
        }

        $storedLastLoggedAt = $siteReport->lastLoggedAt($alertLevel);

        if ($storedLastLoggedAt === null) {
            return true;
        }

        return $lastLoggedAt->greaterThan($storedLastLoggedAt);
    }

    public function lastLoggedAt(AlertLevel $alertLevel): ?CarbonImmutable
    {
        return match ($alertLevel) {
            AlertLevel::CRITICAL => $this->critical,
            AlertLevel::NOTICE => $this->notice,
            AlertLevel::WARNING => $this->warning,
        };
    }
}
