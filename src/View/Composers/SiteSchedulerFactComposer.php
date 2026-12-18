<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Composers;

use Illuminate\Contracts\View\View;
use Maarheeze\Compass\Analyser\Processes\SchedulerHealthClassifier;
use Maarheeze\Compass\Models\SiteReport;
use Webmozart\Assert\Assert;

readonly class SiteSchedulerFactComposer
{
    public function __construct(
        private SchedulerHealthClassifier $schedulerHealthClassifier,
    ) {
    }

    public function compose(View $view): void
    {
        $siteReport = Assert::isInstanceOf($view->getData()['siteReport'], SiteReport::class);
        $schedulerHealth = $this->schedulerHealthClassifier->classify($siteReport);

        $view->with([
            'scheduledTaskCount' => $schedulerHealth->isJudged() ? $siteReport->scheduledTasks()->count() : null,
            'schedulerHealth' => $schedulerHealth,
        ]);
    }
}
