<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Sites;

readonly class CollectedSite
{
    public function __construct(
        public string $externalId,
        public string $name,
        public string $url,
        public ?string $sourceUrl,
        public ?string $phpVersion,
        public ?string $repositoryUrl,
        public ?string $repositoryBranch,
        public ?bool $autoDeploy,
        public string $serverExternalId,
        public string $serverName,
        public ?string $serverIpAddress,
        public ?string $serverOperatingSystem,
        public ?CollectedDeployment $latestDeployment,
    ) {
    }
}
