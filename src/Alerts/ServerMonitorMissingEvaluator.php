<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\Types\ServerMonitorMissing;
use Maarheeze\Compass\Collections\RequiredServerMonitorCollection;
use Maarheeze\Compass\Models\Server;
use Psr\Clock\ClockInterface;

use function sprintf;

readonly class ServerMonitorMissingEvaluator
{
    public function __construct(
        private ClockInterface $clock,
    ) {
    }

    public function conditionObservation(Server $server): ConditionObservation
    {
        $requiredServerMonitorsMissing = $server->requiredMonitors->requiredServerMonitorsMissingFrom($server->monitors);

        return new ConditionObservation(
            new ServerMonitorMissing(),
            $server,
            $this->observedCondition($server->requiredMonitors, $requiredServerMonitorsMissing),
            $this->reason($requiredServerMonitorsMissing),
            CarbonImmutable::instance($this->clock->now()),
        );
    }

    private function observedCondition(
        RequiredServerMonitorCollection $requiredServerMonitors,
        RequiredServerMonitorCollection $requiredServerMonitorsMissing,
    ): ConditionState {
        return match (true) {
            $requiredServerMonitors->isEmpty() => ConditionState::NOT_APPLICABLE,
            $requiredServerMonitorsMissing->isNotEmpty() => ConditionState::ACTIVE,
            default => ConditionState::RESOLVED,
        };
    }

    private function reason(RequiredServerMonitorCollection $requiredServerMonitorsMissing): ?AlertReason
    {
        if ($requiredServerMonitorsMissing->isEmpty()) {
            return null;
        }

        return new AlertReason(
            'compass::alert-reason.monitors_missing',
            sprintf('%d', $requiredServerMonitorsMissing->count()),
        );
    }
}
