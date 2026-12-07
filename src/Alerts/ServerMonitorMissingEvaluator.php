<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\Types\ServerMonitorMissing;
use Maarheeze\Compass\Models\RequiredServerMonitor;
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
            CarbonImmutable::instance($this->clock->now()),
        );
    }

    private function hasRequiredMonitorMissing(Server $server): bool
    {
        $serverMonitors = $server->monitors;

        return $server->requiredMonitors->contains(static function (RequiredServerMonitor $requiredServerMonitor) use ($serverMonitors): bool {
            return !$serverMonitors->hasMonitorMatching($requiredServerMonitor);
        });
    }

    private function observedCondition(Server $server): ConditionState
    {
        return match (true) {
            $server->requiredMonitors->isEmpty() => ConditionState::NOT_APPLICABLE,
            $this->hasRequiredMonitorMissing($server) => ConditionState::ACTIVE,
            default => ConditionState::RESOLVED,
        };
    }
}
