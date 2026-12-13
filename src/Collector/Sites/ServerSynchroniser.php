<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Sites;

use Illuminate\Database\ConnectionInterface;
use Maarheeze\Compass\Collections\CollectedSiteCollection;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Models\Server;

use function array_keys;
use function array_values;

readonly class ServerSynchroniser
{
    public function __construct(
        private CollectorLogger $collectorLogger,
        private ConnectionInterface $connection,
    ) {
    }

    public function deleteServersWithoutSites(string $source): void
    {
        $serversWithoutSites = Server::query()
            ->where('source', $source)
            ->whereDoesntHave('sites')
            ->with('monitors')
            ->get();

        $this->connection->transaction(static function () use ($serversWithoutSites): void {
            foreach ($serversWithoutSites as $serverWithoutSites) {
                foreach ($serverWithoutSites->monitors as $serverMonitor) {
                    $serverMonitor->delete();
                }

                $serverWithoutSites->delete();
            }
        });

        $this->collectorLogger->debug('Servers deleted', [
            'servers' => $serversWithoutSites->pluck('name')->all(),
        ]);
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
