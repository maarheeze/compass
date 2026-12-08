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
use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\AlertSubject;
use Maarheeze\Compass\Collector\CollectingFailed;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Concerns\RetriesWhileLocked;
use Maarheeze\Compass\Collector\Events\SiteInspected;
use Maarheeze\Compass\Collector\Events\SiteLogEntryFound;
use Maarheeze\Compass\Collector\MissingState;
use Maarheeze\Compass\Collector\SiteReports\Client\SiteReportCollector;
use Maarheeze\Compass\Collector\SiteReports\CollectedSiteReport;
use Maarheeze\Compass\Collector\SiteReports\SiteClientSettingsCheck;
use Maarheeze\Compass\Collector\SiteReports\SiteReportSynchroniser;
use Maarheeze\Compass\Collector\SubjectJob;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteReport;
use Throwable;

use function array_filter;
use function array_values;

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

        if ($this->isMissing()) {
            $collectorLogger->debug('Site inspection skipped for a missing site');

            return;
        }

        if ($this->hasDisabledClientCheck()) {
            $collectorLogger->debug('Site inspection skipped for a disabled client check');

            return;
        }

        $siteReport = $this->site->report()->firstOrNew();
        $collectedSiteReport = $siteReportCollector->siteReport($siteReport);
        $alertLevelsWithNewLogEntry = $this->alertLevelsWithNewLogEntry($siteReport, $collectedSiteReport);
        $siteReportSynchroniser->storeReport($siteReport, $collectedSiteReport, $schedulerGraceMinutes);

        $collectorLogger->debug('Site inspected', ['status' => $siteReport->status->value]);

        $events->dispatch(new SiteInspected($siteReport));

        foreach ($alertLevelsWithNewLogEntry as $alertLevel) {
            $collectorLogger->debug('Site log entry found', ['alert_level' => $alertLevel->value]);

            $events->dispatch(new SiteLogEntryFound($siteReport, $alertLevel));
        }
    }

    public function lockKey(): string
    {
        return $this->site->id->toString();
    }

    public function skipsSubject(): bool
    {
        return $this->isMissing() || $this->hasDisabledClientCheck();
    }

    public function subject(): AlertSubject&Model
    {
        return $this->site;
    }

    /**
     * @return list<AlertLevel>
     */
    private function alertLevelsWithNewLogEntry(SiteReport $siteReport, CollectedSiteReport $collectedSiteReport): array
    {
        $collectedLastLoggedAt = $collectedSiteReport->lastLoggedAt;

        if ($collectedLastLoggedAt === null) {
            return [];
        }

        return array_values(array_filter(
            AlertLevel::bySeverity(),
            static function (AlertLevel $alertLevel) use ($collectedLastLoggedAt, $siteReport): bool {
                return $collectedLastLoggedAt->hasNewLogEntry($alertLevel, $siteReport);
            },
        ));
    }

    private function hasDisabledClientCheck(): bool
    {
        return $this->site->clientSettings()->firstOrNew()->check === SiteClientSettingsCheck::DISABLED;
    }

    private function isMissing(): bool
    {
        return $this->site->missingState() !== MissingState::COLLECTED;
    }
}
