<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\ServerMonitors;

use Carbon\CarbonImmutable;

readonly class CollectedServerMonitor
{
    public function __construct(
        public string $externalId,
        public ServerMonitorType $type,
        public ServerMonitorOperator $operator,
        public float $threshold,
        public ServerMonitorState $state,
        public ?CarbonImmutable $stateChangedAt,
    ) {
    }
}
