<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\ServerMonitors;

readonly class ConfiguredServerMonitor
{
    public function __construct(
        public ServerMonitorType $type,
        public ServerMonitorOperator $operator,
        public float $threshold,
    ) {
    }
}
