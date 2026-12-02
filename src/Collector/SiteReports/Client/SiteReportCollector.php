<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\SiteReports\Client;

use Maarheeze\Compass\Collector\CollectingFailed;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\SiteReports\CollectedSiteReport;
use Maarheeze\Compass\Collector\SiteReports\SiteClientSettingsCheck;
use Maarheeze\Compass\Models\ComposerLockPackage;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteReport;
use Random\Randomizer;

use function bin2hex;

readonly class SiteReportCollector
{
    private const string CLIENT_PACKAGE_NAME = 'maarheeze/compass-client-laravel';

    public function __construct(
        private CollectorLogger $collectorLogger,
        private Randomizer $randomizer,
        private SiteClient $siteClient,
    ) {
    }

    /**
     * @throws CollectingFailed
     */
    public function siteReport(SiteReport $siteReport): CollectedSiteReport
    {
        if (!$this->checksClient($siteReport->site)) {
            return CollectedSiteReport::unknown();
        }

        $siteQuery = new SiteQuery($this->siteClient);

        try {
            $clientReport = $siteQuery->report($siteReport, $this->siteKey($siteReport->site));
        } catch (ClientIncorrect) {
            return CollectedSiteReport::incorrect();
        } catch (ClientUnknown) {
            $this->collectorLogger->debug('Site report unknown for an answer without the client header', [
                'site' => $siteReport->site->name,
            ]);

            return CollectedSiteReport::unknown();
        } catch (ClientUnauthorised) {
            return CollectedSiteReport::unauthorised();
        } catch (ClientRequestFailed $clientRequestFailed) {
            throw CollectingFailed::fromThrowable($clientRequestFailed);
        }

        return CollectedSiteReport::ok(
            $clientReport->appDebug,
            $clientReport->appEnv,
            $clientReport->appName,
            $clientReport->endpoints,
            $clientReport->maintenanceMode,
            $clientReport->queueDriver,
            $clientReport->scheduler,
        );
    }

    private function checksClient(Site $site): bool
    {
        if ($site->clientSettings()->firstOrNew()->check === SiteClientSettingsCheck::ENABLED) {
            $this->collectorLogger->debug('Site report asked for a site whose client check is enabled', [
                'site' => $site->name,
            ]);

            return true;
        }

        if (!$site->hasDeployment()) {
            $this->collectorLogger->debug('Site report skipped for a site without a deployment', [
                'site' => $site->name,
            ]);

            return false;
        }

        $repository = $site->repository;

        if ($repository === null) {
            return true;
        }

        $locksClient = ComposerLockPackage::query()
            ->ofRepository($repository)
            ->named(self::CLIENT_PACKAGE_NAME)
            ->exists();

        if (!$locksClient) {
            $this->collectorLogger->debug('Site report skipped for a site whose repository lacks the client', [
                'site' => $site->name,
            ]);
        }

        return $locksClient;
    }

    private function siteKey(Site $site): string
    {
        if ($site->key !== null) {
            return $site->key;
        }

        $siteKey = bin2hex($this->randomizer->getBytes(32));
        $site->update(['key' => $siteKey]);

        return $siteKey;
    }
}
