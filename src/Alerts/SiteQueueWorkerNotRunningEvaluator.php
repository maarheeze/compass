<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\Types\SiteQueueWorkerNotRunning;
use Maarheeze\Compass\Analyser\Processes\QueueWorkerHealth;
use Maarheeze\Compass\Analyser\Processes\QueueWorkerHealthClassifier;
use Maarheeze\Compass\Collector\SiteProcesses\QueueWorkerState;
use Maarheeze\Compass\Models\Site;
use Psr\Clock\ClockInterface;
use Webmozart\Assert\Assert;

readonly class SiteQueueWorkerNotRunningEvaluator
{
    public function __construct(
        private ClockInterface $clock,
        private QueueWorkerHealthClassifier $queueWorkerHealthClassifier,
    ) {
    }

    public function conditionObservation(Site $site): ?ConditionObservation
    {
        $observedCondition = $this->observedCondition($this->queueWorkerHealthClassifier->classify($site));

        if ($observedCondition === null) {
            return null;
        }

        return new ConditionObservation(
            new SiteQueueWorkerNotRunning(),
            $site,
            $observedCondition,
            $this->reason($site, $observedCondition),
            CarbonImmutable::instance($this->clock->now()),
        );
    }

    private function observedCondition(QueueWorkerHealth $queueWorkerHealth): ?ConditionState
    {
        return match ($queueWorkerHealth) {
            QueueWorkerHealth::NOT_RUNNING => ConditionState::ACTIVE,
            QueueWorkerHealth::NOT_NEEDED => ConditionState::NOT_APPLICABLE,
            QueueWorkerHealth::RUNNING => ConditionState::RESOLVED,
            QueueWorkerHealth::UNKNOWN => null,
        };
    }

    private function reason(Site $site, ConditionState $observedCondition): ?AlertReason
    {
        if ($observedCondition !== ConditionState::ACTIVE) {
            return null;
        }

        return new AlertReason(Assert::isInstanceOf($site->queue_worker_state, QueueWorkerState::class)->labelKey(), null);
    }
}
