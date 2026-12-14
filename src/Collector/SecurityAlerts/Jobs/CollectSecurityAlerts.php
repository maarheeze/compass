<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\SecurityAlerts\Jobs;

use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Queue\InteractsWithQueue;
use Maarheeze\Compass\Collector\CollectingFailed;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Concerns\RetriesWhileLocked;
use Maarheeze\Compass\Collector\Events\SecurityAlertsCollected;
use Maarheeze\Compass\Collector\LockedJob;
use Maarheeze\Compass\Collector\RequestBudgetExhausted;
use Maarheeze\Compass\Collector\SecurityAlerts\SecurityAlertsCollector;
use Maarheeze\Compass\Collector\SecurityAlerts\SecurityAlertSynchroniser;
use Maarheeze\Compass\Collector\SourceDrivers;
use Maarheeze\Uuid\Uuid;

class CollectSecurityAlerts implements LockedJob
{
    use Batchable;
    use InteractsWithQueue;
    use Queueable;
    use RetriesWhileLocked;

    public function __construct(
        private readonly Uuid $runId,
        private readonly string $source,
    ) {
    }

    /**
     * @throws CollectingFailed
     * @throws RequestBudgetExhausted
     */
    public function handle(
        CollectorLogger $collectorLogger,
        Dispatcher $events,
        SecurityAlertSynchroniser $securityAlertSynchroniser,
        SourceDrivers $sourceDrivers,
    ): void {
        $securityAlertsCollector = $sourceDrivers->collector(
            $this->source,
            SecurityAlertsCollector::class,
        );

        $collectorLogger->info('Security alerts collector started');

        foreach ($securityAlertsCollector->securityAlerts() as $collectedSecurityAlerts) {
            $securityAlertSynchroniser->storeSecurityAlerts(
                $collectedSecurityAlerts,
                $this->source,
                $this->runId,
            );

            $collectorLogger->debug('Security alerts page collected', [
                'security_alert_count' => $collectedSecurityAlerts->count(),
            ]);
        }

        $securityAlertSynchroniser->markUncollectedClosed($this->source, $this->runId);

        $events->dispatch(new SecurityAlertsCollected($this->source));

        $collectorLogger->info('Security alerts collector ended');
    }

    public function lockKey(): string
    {
        return $this->source;
    }
}
