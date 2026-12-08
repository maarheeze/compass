<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\DependabotSecurityUpdates;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Models\Repository;
use Psr\Clock\ClockInterface;

readonly class DependabotSecurityUpdatesSynchroniser
{
    public function __construct(
        private ClockInterface $clock,
    ) {
    }

    public function storeDependabotSecurityUpdates(
        Repository $repository,
        CollectedDependabotSecurityUpdates $collectedDependabotSecurityUpdates,
    ): void {
        $repository->dependabot_security_updates_state = $collectedDependabotSecurityUpdates->dependabotSecurityUpdatesState;
        $repository->dependabot_security_updates_collected_at = CarbonImmutable::instance($this->clock->now());
        $repository->save();
    }
}
