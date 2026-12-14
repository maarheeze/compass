<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\DependabotSecurityAlerts;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Collections\CollectedDependabotSecurityAlertCollection;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Models\DependabotSecurityAlert;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Uuid\Uuid;
use Psr\Clock\ClockInterface;

readonly class DependabotSecurityAlertSynchroniser
{
    public function __construct(
        private ClockInterface $clock,
        private CollectorLogger $collectorLogger,
    ) {
    }

    public function deleteUncollected(string $source, Uuid $runId): void
    {
        $uncollectedDependabotSecurityAlertQuery = DependabotSecurityAlert::query()
            ->ofSource($source)
            ->notReturnedByRun($runId);

        $this->collectorLogger->debug('Dependabot security alerts deleted', [
            'dependabot_security_alerts' => $uncollectedDependabotSecurityAlertQuery->clone()
                ->pluck('external_reference')
                ->all(),
        ]);

        $uncollectedDependabotSecurityAlertQuery->delete();
    }

    public function storeDependabotSecurityAlerts(
        CollectedDependabotSecurityAlertCollection $collectedDependabotSecurityAlerts,
        string $source,
        Uuid $runId,
    ): void {
        $repositoryIds = Repository::query()
            ->ofSource($source)
            ->ofFullNames($collectedDependabotSecurityAlerts->repositoryLookupKeys())
            ->pluck('id', 'full_name');
        $collectedDependabotSecurityAlertQuery = DependabotSecurityAlert::query()
            ->ofSource($source)
            ->ofExternalReferences($collectedDependabotSecurityAlerts->externalReferences());
        $storedExternalReferences = $collectedDependabotSecurityAlertQuery->clone()->pluck('external_reference', 'id');
        $dependabotSecurityAlertValues = [];
        $collectedAt = CarbonImmutable::instance($this->clock->now());

        foreach ($collectedDependabotSecurityAlerts as $collectedDependabotSecurityAlert) {
            $dependabotSecurityAlertValues[] = [
                'repository_id' => $repositoryIds->get($collectedDependabotSecurityAlert->repositoryLookupKey),
                'source' => $source,
                'repository_lookup_key' => $collectedDependabotSecurityAlert->repositoryLookupKey,
                'external_reference' => $collectedDependabotSecurityAlert->externalReference,
                'severity' => $collectedDependabotSecurityAlert->severity,
                'package_name' => $collectedDependabotSecurityAlert->packageName,
                'ecosystem' => $collectedDependabotSecurityAlert->ecosystem,
                'summary' => $collectedDependabotSecurityAlert->summary,
                'source_url' => $collectedDependabotSecurityAlert->sourceUrl,
                'opened_at' => $collectedDependabotSecurityAlert->openedAt,
                'run_id' => $runId,
                'collected_at' => $collectedAt,
            ];
        }

        DependabotSecurityAlert::query()->upsert($dependabotSecurityAlertValues, ['source', 'external_reference']);

        $this->collectorLogger->debug('Dependabot security alerts stored', [
            'created' => $collectedDependabotSecurityAlertQuery
                ->whereKeyNot($storedExternalReferences->keys())
                ->pluck('external_reference')
                ->all(),
            'updated' => $storedExternalReferences->values()->all(),
        ]);
    }
}
