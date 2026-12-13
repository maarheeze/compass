<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\Types\DependabotSecurityUpdatesOff;
use Maarheeze\Compass\Collector\DependabotSecurityUpdates\DependabotSecurityUpdatesState;
use Maarheeze\Compass\Models\Repository;
use Psr\Clock\ClockInterface;
use Webmozart\Assert\Assert;

readonly class DependabotSecurityUpdatesOffEvaluator
{
    public function __construct(
        private ClockInterface $clock,
    ) {
    }

    public function conditionObservation(Repository $repository): ?ConditionObservation
    {
        $observedCondition = $this->observedCondition($repository->dependabot_security_updates_state);

        if ($observedCondition === null) {
            return null;
        }

        return new ConditionObservation(
            new DependabotSecurityUpdatesOff(),
            $repository,
            $observedCondition,
            $this->reason($repository, $observedCondition),
            CarbonImmutable::instance($this->clock->now()),
        );
    }

    private function observedCondition(?DependabotSecurityUpdatesState $dependabotSecurityUpdatesState): ?ConditionState
    {
        return match ($dependabotSecurityUpdatesState) {
            DependabotSecurityUpdatesState::DISABLED, DependabotSecurityUpdatesState::PAUSED => ConditionState::ACTIVE,
            DependabotSecurityUpdatesState::ENABLED => ConditionState::RESOLVED,
            null => null,
        };
    }

    private function reason(Repository $repository, ConditionState $observedCondition): ?AlertReason
    {
        if ($observedCondition !== ConditionState::ACTIVE) {
            return null;
        }

        return new AlertReason(
            Assert::isInstanceOf($repository->dependabot_security_updates_state, DependabotSecurityUpdatesState::class)->labelKey(),
            null,
        );
    }
}
