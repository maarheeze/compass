<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Analyser\Processes;

use Maarheeze\Compass\Collector\SiteReports\SiteReportStatus;
use Maarheeze\Compass\Models\SiteReport;
use Webmozart\Assert\Assert;

readonly class SchedulerHealthClassifier
{
    public function classify(SiteReport $siteReport): SchedulerHealth
    {
        if ($siteReport->status !== SiteReportStatus::OK || !$siteReport->scheduler_reported) {
            return SchedulerHealth::UNKNOWN;
        }

        if ($siteReport->scheduledTasks->isEmpty()) {
            return SchedulerHealth::NO_TASKS;
        }

        if ($siteReport->scheduler_last_ran_at === null) {
            return SchedulerHealth::NEVER_RAN;
        }

        $graceEndsAt = $siteReport->scheduler_last_ran_at->addMinutes(
            Assert::integer($siteReport->scheduler_grace_minutes),
        );

        if ($siteReport->collected_at->isAfter($graceEndsAt)) {
            return SchedulerHealth::OVERDUE;
        }

        return SchedulerHealth::RUNNING;
    }
}
