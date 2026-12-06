<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Sites;

use Maarheeze\Compass\Collections\CollectedSiteCollection;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Models\Deployment;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Uuid\Uuid;

use function count;

readonly class DeploymentSynchroniser
{
    public function __construct(
        private CollectorLogger $collectorLogger,
    ) {
    }

    public function storeLatestDeployments(CollectedSiteCollection $collectedSites, string $source): void
    {
        $siteIds = $this->siteIds($collectedSites, $source);
        $deploymentValues = [];
        $siteIdsWithoutDeployment = [];

        foreach ($collectedSites as $collectedSite) {
            $siteId = $siteIds[$collectedSite->externalId];
            $deploymentValue = $this->deploymentValue($collectedSite, $siteId);

            if ($deploymentValue === null) {
                $siteIdsWithoutDeployment[] = $siteId;
            } else {
                $deploymentValues[] = $deploymentValue;
            }
        }

        Deployment::query()->upsert($deploymentValues, ['site_id']);
        Deployment::query()
            ->whereIn('site_id', $siteIdsWithoutDeployment)
            ->delete();

        $this->collectorLogger->debug('Latest deployments stored', [
            'stored' => count($deploymentValues),
            'deleted' => count($siteIdsWithoutDeployment),
        ]);
    }

    /**
     * @return ?array<string, mixed>
     */
    private function deploymentValue(CollectedSite $collectedSite, Uuid $siteId): ?array
    {
        $latestDeployment = $collectedSite->latestDeployment;

        if ($latestDeployment === null) {
            return null;
        }

        return [
            'site_id' => $siteId,
            'status' => $latestDeployment->status,
            'commit_hash' => $latestDeployment->commitHash,
            'started_at' => $latestDeployment->startedAt,
            'ended_at' => $latestDeployment->endedAt,
        ];
    }

    /**
     * @return array<string, Uuid>
     */
    private function siteIds(CollectedSiteCollection $collectedSites, string $source): array
    {
        $siteIds = [];
        $sites = Site::query()
            ->ofSource($source)
            ->ofExternalIds($collectedSites->externalIds())
            ->get();

        foreach ($sites as $site) {
            $siteIds[$site->external_id] = $site->id;
        }

        return $siteIds;
    }
}
