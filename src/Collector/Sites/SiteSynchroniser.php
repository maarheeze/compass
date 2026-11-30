<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Sites;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Collections\CollectedSiteCollection;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Uuid\Uuid;
use Psr\Clock\ClockInterface;

readonly class SiteSynchroniser
{
    public function __construct(
        private ClockInterface $clock,
        private CollectorLogger $collectorLogger,
        private ServerSynchroniser $serverSynchroniser,
    ) {
    }

    public function markUncollectedMissing(string $source, Uuid $runId): void
    {
        $missingAt = CarbonImmutable::instance($this->clock->now());
        $uncollectedSiteQuery = Site::query()
            ->ofSource($source)
            ->notReturnedByRun($runId)
            ->collected();

        $this->collectorLogger->debug('Sites marked missing', [
            'sites' => $uncollectedSiteQuery->clone()
                ->pluck('name')
                ->all(),
        ]);

        $uncollectedSiteQuery->update(['missing_at' => $missingAt]);
    }

    public function storeSites(
        CollectedSiteCollection $collectedSites,
        string $source,
        int $autoDeployGraceMinutes,
        Uuid $runId,
    ): void {
        $this->serverSynchroniser->storeServers($collectedSites, $source);

        $serverIds = $this->serverIds($collectedSites, $source);
        $collectedSiteQuery = Site::query()
            ->ofSource($source)
            ->ofExternalIds($collectedSites->externalIds());
        $storedSiteNames = $collectedSiteQuery->clone()->pluck('name', 'id');
        $siteValues = [];
        $collectedAt = CarbonImmutable::instance($this->clock->now());

        foreach ($collectedSites as $collectedSite) {
            $siteValues[] = [
                'source' => $source,
                'external_id' => $collectedSite->externalId,
                'name' => $collectedSite->name,
                'url' => $collectedSite->url,
                'source_url' => $collectedSite->sourceUrl,
                'php_version' => $collectedSite->phpVersion,
                'repository_url' => $collectedSite->repositoryUrl,
                'repository_branch' => $collectedSite->repositoryBranch,
                'auto_deploy' => $collectedSite->autoDeploy,
                'auto_deploy_grace_minutes' => $autoDeployGraceMinutes,
                'server_id' => $serverIds[$collectedSite->serverExternalId],
                'deployment_status' => $collectedSite->deploymentStatus,
                'deployed_commit_hash' => $collectedSite->deployedCommitHash,
                'deployment_started_at' => $collectedSite->deploymentStartedAt,
                'deployment_ended_at' => $collectedSite->deploymentEndedAt,
                'run_id' => $runId,
                'collected_at' => $collectedAt,
                'missing_at' => null,
                'missing_ignored_at' => null,
            ];
        }

        Site::query()->upsert($siteValues, ['source', 'external_id']);

        $this->collectorLogger->debug('Sites stored', [
            'created' => $collectedSiteQuery->whereKeyNot($storedSiteNames->keys())
                ->pluck('name')
                ->all(),
            'updated' => $storedSiteNames->values()->all(),
        ]);
    }

    /**
     * @return array<string, Uuid>
     */
    private function serverIds(CollectedSiteCollection $collectedSites, string $source): array
    {
        $serverIds = [];
        $externalIds = $collectedSites->pluck('serverExternalId')
            ->unique()
            ->all();
        $servers = Server::query()
            ->where('source', $source)
            ->whereIn('external_id', $externalIds)
            ->get();

        foreach ($servers as $server) {
            $serverIds[$server->external_id] = $server->id;
        }

        return $serverIds;
    }
}
