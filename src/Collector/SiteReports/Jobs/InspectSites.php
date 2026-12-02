<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\SiteReports\Jobs;

use Illuminate\Bus\Batch;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Concerns\RetriesWhileLocked;
use Maarheeze\Compass\Collector\LockedJob;
use Maarheeze\Compass\Collector\TaskType;
use Maarheeze\Compass\Models\Site;
use Webmozart\Assert\Assert;

class InspectSites implements LockedJob
{
    use Batchable;
    use InteractsWithQueue;
    use Queueable;
    use RetriesWhileLocked;

    public function handle(CollectorLogger $collectorLogger): void
    {
        $batch = Assert::isInstanceOf($this->batch(), Batch::class);
        $collectedSiteChunks = Site::query()
            ->collected()
            ->lazyById()
            ->chunk(100);

        foreach ($collectedSiteChunks as $collectedSites) {
            $inspectSiteJobs = [];

            foreach ($collectedSites as $collectedSite) {
                $inspectSiteJobs[] = new InspectSite($collectedSite);

                $collectorLogger->debug('Site inspection queued', ['site' => $collectedSite->name]);
            }

            $batch->add($inspectSiteJobs);
        }
    }

    public function lockKey(): string
    {
        return TaskType::SITE_REPORTS->value;
    }
}
