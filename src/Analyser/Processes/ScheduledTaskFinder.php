<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Analyser\Processes;

use Maarheeze\Compass\Collections\SiteScheduledTaskCollection;
use Maarheeze\Compass\Models\Site;

readonly class ScheduledTaskFinder
{
    public function __construct(
        private SchedulerHealthClassifier $schedulerHealthClassifier,
    ) {
    }

    public function scheduledTasks(Site $site): SiteScheduledTaskCollection
    {
        $siteReport = $site->report;

        if ($siteReport === null || !$this->schedulerHealthClassifier->classify($siteReport)->isJudged()) {
            return new SiteScheduledTaskCollection();
        }

        return $siteReport->scheduledTasks;
    }
}
