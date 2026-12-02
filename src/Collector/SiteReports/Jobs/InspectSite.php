<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\SiteReports\Jobs;

use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Config\Repository as ConfigurationRepository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Log\Context\Repository as Context;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Maarheeze\Compass\Alerts\AlertSubject;
use Maarheeze\Compass\Collector\CollectingFailed;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Concerns\RetriesWhileLocked;
use Maarheeze\Compass\Collector\Events\SiteInspected;
use Maarheeze\Compass\Collector\MissingState;
use Maarheeze\Compass\Collector\SiteReports\Client\SiteReportCollector;
use Maarheeze\Compass\Collector\SiteReports\SiteReportSynchroniser;
use Maarheeze\Compass\Collector\SubjectJob;
use Maarheeze\Compass\Models\Site;
use Throwable;

class InspectSite implements SubjectJob
{
    use Batchable;
    use InteractsWithQueue;
    use Queueable;
    use RetriesWhileLocked;
    use SerializesModels;

    public function __construct(
        public readonly Site $site,
    ) {
    }

    /**
     * @throws CollectingFailed
     * @throws Throwable
     */
    public function handle(
        CollectorLogger $collectorLogger,
        ConfigurationRepository $configuration,
        Context $context,
        Dispatcher $events,
        SiteReportCollector $siteReportCollector,
        SiteReportSynchroniser $siteReportSynchroniser,
    ): void {
        $schedulerGraceMinutes = $configuration->integer('compass.client.scheduler_grace_minutes');

        $context->add('site', $this->site->name);

        if ($this->skipsSubject()) {
            $collectorLogger->debug('Site inspection skipped for a missing site');

            return;
        }

        $siteReport = $this->site->report()->firstOrNew();
        $siteReportSynchroniser->storeReport(
            $siteReport,
            $siteReportCollector->siteReport($siteReport),
            $schedulerGraceMinutes,
        );

        $collectorLogger->debug('Site inspected', ['status' => $siteReport->status->value]);

        $events->dispatch(new SiteInspected($siteReport));
    }

    public function lockKey(): string
    {
        return $this->site->id->toString();
    }

    public function skipsSubject(): bool
    {
        return $this->site->missingState() !== MissingState::COLLECTED;
    }

    public function subject(): AlertSubject&Model
    {
        return $this->site;
    }
}
