<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\Types\ServerMonitorAlert;
use Maarheeze\Compass\Collections\ServerMonitorCollection;
use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorState;
use Maarheeze\Compass\Models\Server;
use Psr\Clock\ClockInterface;

readonly class ServerMonitorAlertEvaluator
{
    public function __construct(
        private ClockInterface $clock,
    ) {
    }

    public function conditionObservation(Server $server): ?ConditionObservation
    {
        $observedCondition = $this->observedCondition($server->monitors);

        if ($observedCondition === null) {
            return null;
        }

        return new ConditionObservation(
            new ServerMonitorAlert(),
            $server,
            $observedCondition,
            null,
            CarbonImmutable::instance($this->clock->now()),
        );
    }

    private function observedCondition(ServerMonitorCollection $serverMonitors): ?ConditionState
    {
        return match (true) {
            $serverMonitors->isEmpty() => ConditionState::NOT_APPLICABLE,
            $serverMonitors->hasMonitorInState(ServerMonitorState::ALERT) => ConditionState::ACTIVE,
            $serverMonitors->hasMonitorInState(ServerMonitorState::UNKNOWN) => null,
            default => ConditionState::RESOLVED,
        };
    }
}
