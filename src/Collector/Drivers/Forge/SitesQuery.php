<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Drivers\Forge;

use Carbon\CarbonImmutable;
use Generator;
use Maarheeze\Compass\Collections\CollectedSiteCollection;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\RequestBudgetExhausted;
use Maarheeze\Compass\Collector\Sites\CollectedDeployment;
use Maarheeze\Compass\Collector\Sites\CollectedSite;
use Maarheeze\Compass\Collector\Sites\DeploymentStatus;
use UnexpectedValueException;
use Webmozart\Assert\Assert;

use function array_key_exists;
use function preg_match;
use function sprintf;

readonly class SitesQuery
{
    private const string PHP_VERSION_PATTERN = '/^PHP (\d+\.\d+)$/';

    public function __construct(
        private CollectorLogger $collectorLogger,
        private ForgeClient $forgeClient,
        private string $organisation,
    ) {
    }

    /**
     * @return Generator<int, SitesQueryResult>
     *
     * @throws ForgeRequestFailed
     * @throws RequestBudgetExhausted
     */
    public function pages(): Generator
    {
        $sitesQueryResult = $this->getSitesQueryResult(null);

        yield $sitesQueryResult;

        while ($sitesQueryResult->nextCursor !== null) {
            $sitesQueryResult = $this->getSitesQueryResult($sitesQueryResult->nextCursor);

            yield $sitesQueryResult;
        }
    }

    /**
     * @param array<mixed> $siteResource
     * @param array<string, array<mixed>> $includedResources
     */
    private function getCollectedSite(array $siteResource, array $includedResources): CollectedSite
    {
        $siteAttributes = Assert::isArray($siteResource['attributes']);
        $repositoryAttributes = Assert::isArray($siteAttributes['repository']);
        $relationships = Assert::isArray($siteResource['relationships']);
        $serverIdentifier = Assert::isArray(Assert::isArray($relationships['server'])['data']);
        $serverAttributes = $this->getIncludedAttributes($serverIdentifier, $includedResources);
        $latestDeployment = $this->getLatestDeployment(
            Assert::isArray($relationships['latestDeployment'])['data'],
            $includedResources,
        );

        return new CollectedSite(
            Assert::string($siteResource['id']),
            Assert::string($siteAttributes['name']),
            Assert::string($siteAttributes['url']),
            sprintf(
                'https://forge.laravel.com/%s/%s/%s',
                $this->organisation,
                Assert::string($serverAttributes['slug']),
                Assert::string($siteResource['id']),
            ),
            $this->getPhpVersion($siteAttributes),
            Assert::nullOrString($repositoryAttributes['url']),
            Assert::nullOrString($repositoryAttributes['branch']),
            Assert::nullOrBoolean($siteAttributes['quick_deploy']),
            Assert::string($serverIdentifier['id']),
            Assert::string($serverAttributes['name']),
            Assert::nullOrString($serverAttributes['ip_address']),
            $this->getServerOperatingSystem($serverAttributes),
            $latestDeployment,
        );
    }

    /**
     * @param list<mixed> $siteResources
     * @param array<string, array<mixed>> $includedResources
     */
    private function getCollectedSites(array $siteResources, array $includedResources): CollectedSiteCollection
    {
        $collectedSites = new CollectedSiteCollection();

        foreach ($siteResources as $siteResource) {
            $collectedSites->push($this->getCollectedSite(Assert::isArray($siteResource), $includedResources));
        }

        return $collectedSites;
    }

    /**
     * @param array<mixed> $deploymentAttributes
     */
    private function getDeploymentEndedAt(array $deploymentAttributes): ?CarbonImmutable
    {
        if ($deploymentAttributes['ended_at'] === null) {
            return null;
        }

        return CarbonImmutable::parse(Assert::string($deploymentAttributes['ended_at']));
    }

    /**
     * @param array<mixed> $deploymentAttributes
     */
    private function getDeploymentStatus(array $deploymentAttributes): DeploymentStatus
    {
        return match (Assert::string($deploymentAttributes['status'])) {
            'pending', 'queued' => DeploymentStatus::QUEUED,
            'deploying' => DeploymentStatus::RUNNING,
            'finished' => DeploymentStatus::SUCCEEDED,
            'failed', 'failed-build' => DeploymentStatus::FAILED,
            'cancelled' => DeploymentStatus::CANCELLED,
            default => throw new UnexpectedValueException('unknown deployment status'),
        };
    }

    /**
     * @param array<string, array<mixed>> $includedResources
     *
     * @return array<mixed>
     */
    private function getIncludedAttributes(mixed $resourceIdentifier, array $includedResources): array
    {
        $resourceKey = $this->getResourceKey(Assert::isArray($resourceIdentifier));
        Assert::keyExists($includedResources, $resourceKey);

        return Assert::isArray($includedResources[$resourceKey]['attributes']);
    }

    /**
     * @param array<mixed> $sitesResponse
     *
     * @return array<string, array<mixed>>
     */
    private function getIncludedResources(array $sitesResponse): array
    {
        if (!array_key_exists('included', $sitesResponse)) {
            return [];
        }

        $includedResources = [];

        foreach (Assert::isList($sitesResponse['included']) as $includedResource) {
            Assert::isArray($includedResource);
            $includedResources[$this->getResourceKey($includedResource)] = $includedResource;
        }

        return $includedResources;
    }

    /**
     * @param array<string, array<mixed>> $includedResources
     */
    private function getLatestDeployment(mixed $deploymentIdentifier, array $includedResources): ?CollectedDeployment
    {
        if ($deploymentIdentifier === null) {
            return null;
        }

        $deploymentAttributes = $this->getIncludedAttributes($deploymentIdentifier, $includedResources);

        return new CollectedDeployment(
            $this->getDeploymentStatus($deploymentAttributes),
            Assert::nullOrString(Assert::isArray($deploymentAttributes['commit'])['hash']),
            CarbonImmutable::parse(Assert::string($deploymentAttributes['started_at'])),
            $this->getDeploymentEndedAt($deploymentAttributes),
        );
    }

    /**
     * @param array<mixed> $metaResponse
     */
    private function getNextCursor(array $metaResponse): ?string
    {
        return Assert::nullOrString($metaResponse['next_cursor']);
    }

    /**
     * @param array<mixed> $siteAttributes
     */
    private function getPhpVersion(array $siteAttributes): ?string
    {
        $forgePhpVersion = Assert::nullOrString($siteAttributes['php_version']);

        if ($forgePhpVersion === null) {
            return null;
        }

        if (preg_match(self::PHP_VERSION_PATTERN, $forgePhpVersion, $phpVersionParts) !== 1) {
            $this->collectorLogger->debug('PHP version left unknown, Forge sent a format that is not read', [
                'php_version' => $forgePhpVersion,
            ]);

            return null;
        }

        return $phpVersionParts[1];
    }

    /**
     * @param array<mixed> $serverAttributes
     */
    private function getServerOperatingSystem(array $serverAttributes): ?string
    {
        $ubuntuVersion = Assert::nullOrString($serverAttributes['ubuntu_version']);

        if ($ubuntuVersion === null) {
            return null;
        }

        return sprintf('Ubuntu %s', $ubuntuVersion);
    }

    /**
     * @param array<mixed> $resource
     */
    private function getResourceKey(array $resource): string
    {
        return sprintf('%s:%s', Assert::string($resource['type']), Assert::string($resource['id']));
    }

    /**
     * @throws ForgeRequestFailed
     * @throws RequestBudgetExhausted
     */
    private function getSitesQueryResult(?string $cursor): SitesQueryResult
    {
        $response = $this->forgeClient->get(sprintf('orgs/%s/sites', $this->organisation), [
            'include' => 'server,latestDeployment',
            'page[size]' => 100,
            'page[cursor]' => $cursor,
        ]);
        $sitesResponse = Assert::isArray($response->json());
        $includedResources = $this->getIncludedResources($sitesResponse);

        return new SitesQueryResult(
            $this->getCollectedSites(Assert::isList($sitesResponse['data']), $includedResources),
            $this->getNextCursor(Assert::isArray($sitesResponse['meta'])),
        );
    }
}
