<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Analyser\Processes;

use Maarheeze\Compass\Collector\SiteProcesses\QueueWorkerState;
use Maarheeze\Compass\Collector\SiteReports\SiteReportStatus;
use Maarheeze\Compass\Models\Site;

readonly class QueueWorkerHealthClassifier
{
    private const string SYNC_QUEUE_DRIVER = 'sync';

    public function classify(Site $site): QueueWorkerHealth
    {
        $queueDriver = $this->queueDriver($site);

        if ($queueDriver === null) {
            return QueueWorkerHealth::UNKNOWN;
        }

        if ($queueDriver === self::SYNC_QUEUE_DRIVER) {
            return QueueWorkerHealth::NOT_NEEDED;
        }

        return match ($site->queue_worker_state) {
            null, QueueWorkerState::UNKNOWN => QueueWorkerHealth::UNKNOWN,
            QueueWorkerState::RUNNING, QueueWorkerState::STARTING => QueueWorkerHealth::RUNNING,
            QueueWorkerState::NOT_CONFIGURED,
            QueueWorkerState::STOPPED,
            QueueWorkerState::FAILING => QueueWorkerHealth::NOT_RUNNING,
        };
    }

    private function queueDriver(Site $site): ?string
    {
        $siteReport = $site->report;

        if ($siteReport === null || $siteReport->status !== SiteReportStatus::OK) {
            return null;
        }

        return $siteReport->queue_driver;
    }
}
