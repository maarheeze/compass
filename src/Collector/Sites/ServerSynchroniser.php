<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Sites;

use Maarheeze\Compass\Collections\CollectedSiteCollection;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Models\Server;

use function array_keys;
use function array_values;

readonly class ServerSynchroniser
{
    public function __construct(
        private CollectorLogger $collectorLogger,
    ) {
    }

    public function deleteServersWithoutSites(string $source): void
    {
        $serverWithoutSitesQuery = Server::query()
            ->where('source', $source)
            ->whereDoesntHave('sites');

        $this->collectorLogger->debug('Servers deleted', [
            'servers' => $serverWithoutSitesQuery->clone()
                ->pluck('name')
                ->all(),
        ]);

        $serverWithoutSitesQuery->delete();
    }

    public function storeServers(CollectedSiteCollection $collectedSites, string $source): void
    {
        $serverValues = [];

        foreach ($collectedSites as $collectedSite) {
            $serverValues[$collectedSite->serverExternalId] = [
                'source' => $source,
                'external_id' => $collectedSite->serverExternalId,
                'name' => $collectedSite->serverName,
                'ip_address' => $collectedSite->serverIpAddress,
                'operating_system' => $collectedSite->serverOperatingSystem,
            ];
        }

        $collectedServerQuery = Server::query()
            ->where('source', $source)
            ->whereIn('external_id', array_keys($serverValues));
        $storedServerNames = $collectedServerQuery->clone()->pluck('name', 'id');

        Server::query()->upsert(array_values($serverValues), ['source', 'external_id']);

        $this->collectorLogger->debug('Servers stored', [
            'created' => $collectedServerQuery->whereKeyNot($storedServerNames->keys())
                ->pluck('name')
                ->all(),
            'updated' => $storedServerNames->values()->all(),
        ]);
    }
}
