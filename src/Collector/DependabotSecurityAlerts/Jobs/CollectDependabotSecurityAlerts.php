<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\DependabotSecurityAlerts\Jobs;

use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Maarheeze\Compass\Collector\CollectingFailed;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Concerns\RetriesWhileLocked;
use Maarheeze\Compass\Collector\DependabotSecurityAlerts\DependabotSecurityAlertsCollector;
use Maarheeze\Compass\Collector\DependabotSecurityAlerts\DependabotSecurityAlertSynchroniser;
use Maarheeze\Compass\Collector\LockedJob;
use Maarheeze\Compass\Collector\RequestBudgetExhausted;
use Maarheeze\Compass\Collector\SourceDrivers;
use Maarheeze\Uuid\Uuid;

class CollectDependabotSecurityAlerts implements LockedJob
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
        DependabotSecurityAlertSynchroniser $dependabotSecurityAlertSynchroniser,
        SourceDrivers $sourceDrivers,
    ): void {
        $dependabotSecurityAlertsCollector = $sourceDrivers->collector(
            $this->source,
            DependabotSecurityAlertsCollector::class,
        );

        $collectorLogger->info('Dependabot security alerts collector started');

        foreach ($dependabotSecurityAlertsCollector->dependabotSecurityAlerts() as $collectedDependabotSecurityAlerts) {
            $dependabotSecurityAlertSynchroniser->storeDependabotSecurityAlerts(
                $collectedDependabotSecurityAlerts,
                $this->source,
                $this->runId,
            );

            $collectorLogger->debug('Dependabot security alerts page collected', [
                'dependabot_security_alert_count' => $collectedDependabotSecurityAlerts->count(),
            ]);
        }

        $dependabotSecurityAlertSynchroniser->deleteUncollected($this->source, $this->runId);

        $collectorLogger->info('Dependabot security alerts collector ended');
    }

    public function lockKey(): string
    {
        return $this->source;
    }
}
