<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\ServerMonitors;

readonly class CollectedServerMonitor
{
    public function __construct(
        public string $externalId,
        public ServerMonitorType $type,
        public ServerMonitorOperator $operator,
        public float $threshold,
        public ServerMonitorState $state,
    ) {
    }
}
