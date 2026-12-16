<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Listeners\SiteReport;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Maarheeze\Compass\Alerts\AlertReason;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\Types\SiteSchedulerNotRunning;
use Maarheeze\Compass\Analyser\Processes\SchedulerHealth;
use Maarheeze\Compass\Analyser\Processes\SchedulerHealthClassifier;
use Maarheeze\Compass\Collections\ConditionObservationCollection;
use Maarheeze\Compass\Collector\Events\SiteInspected;
use Psr\Clock\ClockInterface;

readonly class EvaluateSiteSchedulerNotRunning implements ShouldQueue
{
    public function __construct(
        private ClockInterface $clock,
        private QueueingDispatcher $dispatcher,
        private SchedulerHealthClassifier $schedulerHealthClassifier,
    ) {
    }

    public function handle(SiteInspected $siteInspected): void
    {
        $siteReport = $siteInspected->siteReport;
        $schedulerHealth = $this->schedulerHealthClassifier->classify($siteReport);
        $observedCondition = $this->observedCondition($schedulerHealth);

        if ($observedCondition === null) {
            return;
        }

        $this->dispatcher->dispatch(new HandleConditionObservations(new ConditionObservationCollection([
            new ConditionObservation(
                new SiteSchedulerNotRunning(),
                $siteReport->site,
                $observedCondition,
                $this->reason($schedulerHealth, $observedCondition),
                CarbonImmutable::instance($this->clock->now()),
            ),
        ])));
    }

    private function observedCondition(SchedulerHealth $schedulerHealth): ?ConditionState
    {
        return match ($schedulerHealth) {
            SchedulerHealth::NEVER_RAN, SchedulerHealth::OVERDUE => ConditionState::ACTIVE,
            SchedulerHealth::NO_TASKS => ConditionState::NOT_APPLICABLE,
            SchedulerHealth::RUNNING => ConditionState::RESOLVED,
            SchedulerHealth::UNKNOWN => null,
        };
    }

    private function reason(SchedulerHealth $schedulerHealth, ConditionState $observedCondition): ?AlertReason
    {
        if ($observedCondition !== ConditionState::ACTIVE) {
            return null;
        }

        return new AlertReason($schedulerHealth->labelKey(), null);
    }
}
