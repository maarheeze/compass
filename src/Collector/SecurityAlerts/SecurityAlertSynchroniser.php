<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\SecurityAlerts;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Collections\CollectedSecurityAlertCollection;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\SecurityAlert;
use Maarheeze\Uuid\Uuid;
use Psr\Clock\ClockInterface;

readonly class SecurityAlertSynchroniser
{
    public function __construct(
        private ClockInterface $clock,
        private CollectorLogger $collectorLogger,
    ) {
    }

    public function markUncollectedClosed(string $source, Uuid $runId): void
    {
        $closedAt = CarbonImmutable::instance($this->clock->now());
        $uncollectedSecurityAlertQuery = SecurityAlert::query()
            ->ofSource($source)
            ->notReturnedByRun($runId)
            ->open();

        $this->collectorLogger->debug('Security alerts marked closed', [
            'security_alerts' => $uncollectedSecurityAlertQuery->clone()
                ->pluck('external_reference')
                ->all(),
        ]);

        $uncollectedSecurityAlertQuery->update(['closed_at' => $closedAt]);
    }

    public function storeSecurityAlerts(
        CollectedSecurityAlertCollection $collectedSecurityAlerts,
        string $source,
        Uuid $runId,
    ): void {
        $repositoryIds = Repository::query()
            ->ofSource($source)
            ->ofFullNames($collectedSecurityAlerts->repositoryLookupKeys())
            ->pluck('id', 'full_name');
        $collectedSecurityAlertQuery = SecurityAlert::query()
            ->ofSource($source)
            ->ofExternalReferences($collectedSecurityAlerts->externalReferences());
        $storedExternalReferences = $collectedSecurityAlertQuery->clone()->pluck('external_reference', 'id');
        $securityAlertValues = [];
        $collectedAt = CarbonImmutable::instance($this->clock->now());

        foreach ($collectedSecurityAlerts as $collectedSecurityAlert) {
            $securityAlertValues[] = [
                'repository_id' => $repositoryIds->get($collectedSecurityAlert->repositoryLookupKey),
                'source' => $source,
                'repository_lookup_key' => $collectedSecurityAlert->repositoryLookupKey,
                'external_reference' => $collectedSecurityAlert->externalReference,
                'severity' => $collectedSecurityAlert->severity,
                'package_name' => $collectedSecurityAlert->packageName,
                'ecosystem' => $collectedSecurityAlert->ecosystem,
                'summary' => $collectedSecurityAlert->summary,
                'source_url' => $collectedSecurityAlert->sourceUrl,
                'opened_at' => $collectedSecurityAlert->openedAt,
                'run_id' => $runId,
                'collected_at' => $collectedAt,
                'closed_at' => null,
            ];
        }

        SecurityAlert::query()->upsert($securityAlertValues, ['source', 'external_reference']);

        $this->collectorLogger->debug('Security alerts stored', [
            'created' => $collectedSecurityAlertQuery
                ->whereKeyNot($storedExternalReferences->keys())
                ->pluck('external_reference')
                ->all(),
            'updated' => $storedExternalReferences->values()->all(),
        ]);
    }
}
