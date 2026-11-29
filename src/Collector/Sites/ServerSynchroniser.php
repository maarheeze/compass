<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Sites;

use Maarheeze\Compass\Collections\CollectedSiteCollection;
use Maarheeze\Compass\Models\Server;

use function array_values;

readonly class ServerSynchroniser
{
    public function deleteServersWithoutSites(string $source): void
    {
        Server::query()
            ->where('source', $source)
            ->whereDoesntHave('sites')
            ->delete();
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
            ];
        }

        Server::query()->upsert(array_values($serverValues), ['source', 'external_id']);
    }
}
