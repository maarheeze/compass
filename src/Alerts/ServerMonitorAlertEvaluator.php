<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\Types\ServerMonitorAlert;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorState;
use Maarheeze\Compass\Models\ServerMonitor;
use Psr\Clock\ClockInterface;

readonly class ServerMonitorAlertEvaluator
{
    public function __construct(
        private ClockInterface $clock,
    ) {
    }

    public function conditionObservation(ServerMonitor $serverMonitor): ?ConditionObservation
    {
        $observedCondition = $this->observedCondition($serverMonitor->state);

        if ($observedCondition === null) {
            return null;
        }

        return new ConditionObservation(
            new ServerMonitorAlert(),
            $serverMonitor,
            $observedCondition,
            null,
            CarbonImmutable::instance($this->clock->now()),
        );
    }

    private function observedCondition(ServerMonitorState $serverMonitorState): ?ConditionState
    {
        return match ($serverMonitorState) {
            ServerMonitorState::ALERT => ConditionState::ACTIVE,
            ServerMonitorState::OK => ConditionState::RESOLVED,
            ServerMonitorState::UNKNOWN => null,
        };
    }
}
