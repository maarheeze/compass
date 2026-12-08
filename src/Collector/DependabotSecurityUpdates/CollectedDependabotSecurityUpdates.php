<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\DependabotSecurityUpdates;

readonly class CollectedDependabotSecurityUpdates
{
    public function __construct(
        public DependabotSecurityUpdatesState $dependabotSecurityUpdatesState,
    ) {
    }
}
