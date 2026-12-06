<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Sites;

use Carbon\CarbonImmutable;

readonly class CollectedDeployment
{
    public function __construct(
        public DeploymentStatus $status,
        public ?string $commitHash,
        public CarbonImmutable $startedAt,
        public ?CarbonImmutable $endedAt,
    ) {
    }
}
