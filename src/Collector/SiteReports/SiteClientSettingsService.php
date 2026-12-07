<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\SiteReports;

use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\RunRecorder;
use Maarheeze\Compass\Models\Site;

readonly class SiteClientSettingsService
{
    public function __construct(
        private CollectorLogger $collectorLogger,
        private RunRecorder $runRecorder,
        private SiteReportSynchroniser $siteReportSynchroniser,
    ) {
    }

    public function update(Site $site, SiteClientSettingsCheck $check, ?string $path, ?string $key): void
    {
        $site->clientSettings()->updateOrCreate([], [
            'check' => $check,
            'key' => $key,
            'path' => $path,
        ]);

        if ($check !== SiteClientSettingsCheck::DISABLED) {
            $this->runRecorder->startSiteInspection($site);

            return;
        }

        $siteReport = $site->report()->first();

        if ($siteReport === null) {
            return;
        }

        $this->siteReportSynchroniser->delete($siteReport);

        $this->collectorLogger->debug('Site report deleted for a disabled client check', ['site' => $site->name]);
    }
}
