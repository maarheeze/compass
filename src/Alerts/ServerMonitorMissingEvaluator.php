<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\Types\ServerMonitorMissing;
use Maarheeze\Compass\Models\Server;
use Psr\Clock\ClockInterface;

readonly class ServerMonitorMissingEvaluator
{
    public function __construct(
        private ClockInterface $clock,
    ) {
    }

    public function conditionObservation(Server $server): ConditionObservation
    {
        return new ConditionObservation(
            new ServerMonitorMissing(),
            $server,
            $this->observedCondition($server),
            null,
            CarbonImmutable::instance($this->clock->now()),
        );
    }

    private function observedCondition(Server $server): ConditionState
    {
        $requiredServerMonitors = $server->requiredMonitors;
        $requiredServerMonitorsMissing = $requiredServerMonitors->requiredServerMonitorsMissingFrom($server->monitors);

        return match (true) {
            $requiredServerMonitors->isEmpty() => ConditionState::NOT_APPLICABLE,
            $requiredServerMonitorsMissing->isNotEmpty() => ConditionState::ACTIVE,
            default => ConditionState::RESOLVED,
        };
    }
}
