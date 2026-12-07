<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Drivers\Forge;

use Generator;
use Maarheeze\Compass\Collections\CollectedServerMonitorCollection;
use Maarheeze\Compass\Collections\CollectedSiteCollection;
use Maarheeze\Compass\Collections\CollectedSiteDomainCollection;
use Maarheeze\Compass\Collector\CollectingFailed;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\RequestBudgetExhausted;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorsCollector;
use Maarheeze\Compass\Collector\SiteDomains\SiteDomainsCollector;
use Maarheeze\Compass\Collector\SiteProcesses\CollectedSiteProcesses;
use Maarheeze\Compass\Collector\SiteProcesses\SiteProcessesCollector;
use Maarheeze\Compass\Collector\Sites\SitesCollector;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\Site;

readonly class ForgeDriver implements ServerMonitorsCollector, SiteDomainsCollector, SiteProcessesCollector, SitesCollector
{
    public function __construct(
        private CollectorLogger $collectorLogger,
        private ForgeClient $forgeClient,
        private string $organisation,
        private string $serverPattern,
    ) {
    }

    /**
     * @throws CollectingFailed
     * @throws RequestBudgetExhausted
     */
    public function serverMonitors(Server $server): CollectedServerMonitorCollection
    {
        $serverMonitorsQuery = new ServerMonitorsQuery($this->forgeClient, $this->organisation);

        try {
            return $serverMonitorsQuery->serverMonitors($server);
        } catch (ForgeRequestFailed $forgeRequestFailed) {
            throw CollectingFailed::fromThrowable($forgeRequestFailed);
        }
    }

    /**
     * @throws CollectingFailed
     * @throws RequestBudgetExhausted
     */
    public function siteDomains(Site $site): CollectedSiteDomainCollection
    {
        $siteDomainsQuery = new SiteDomainsQuery($this->forgeClient, $this->organisation);

        try {
            return $siteDomainsQuery->siteDomains($site);
        } catch (ForgeRequestFailed $forgeRequestFailed) {
            throw CollectingFailed::fromThrowable($forgeRequestFailed);
        }
    }

    /**
     * @throws CollectingFailed
     * @throws RequestBudgetExhausted
     */
    public function siteProcesses(Site $site): CollectedSiteProcesses
    {
        $siteProcessesQuery = new SiteProcessesQuery($this->forgeClient, $this->organisation);

        try {
            return $siteProcessesQuery->siteProcesses($site);
        } catch (ForgeRequestFailed $forgeRequestFailed) {
            throw CollectingFailed::fromThrowable($forgeRequestFailed);
        }
    }

    /**
     * @return Generator<int, CollectedSiteCollection>
     *
     * @throws CollectingFailed
     * @throws RequestBudgetExhausted
     */
    public function sites(): Generator
    {
        $sitesQuery = new SitesQuery($this->collectorLogger, $this->forgeClient, $this->organisation);

        try {
            foreach ($sitesQuery->pages() as $sitesQueryResult) {
                yield $sitesQueryResult->collectedSites->onServersMatching($this->serverPattern);
            }
        } catch (ForgeRequestFailed $forgeRequestFailed) {
            throw CollectingFailed::fromThrowable($forgeRequestFailed);
        }
    }
}
