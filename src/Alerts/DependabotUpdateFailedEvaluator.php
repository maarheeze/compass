<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Alerts\Types\DependabotUpdateFailed;
use Maarheeze\Compass\Collections\CollectedWorkflowRunCollection;
use Maarheeze\Compass\Collector\WorkflowRuns\CollectedWorkflowRun;
use Maarheeze\Compass\Models\Repository;
use Psr\Clock\ClockInterface;

readonly class DependabotUpdateFailedEvaluator
{
    private const string DEPENDABOT_WORKFLOW_PATH = 'dynamic/dependabot/dependabot-updates';

    public function __construct(
        private ClockInterface $clock,
    ) {
    }

    public function conditionObservation(
        Repository $repository,
        CollectedWorkflowRunCollection $failedWorkflowRuns,
    ): ?ConditionObservation {
        $hasFailedDependabotRun = $failedWorkflowRuns->contains(static function (CollectedWorkflowRun $failedWorkflowRun): bool {
            return $failedWorkflowRun->workflowPath === self::DEPENDABOT_WORKFLOW_PATH;
        });

        if (!$hasFailedDependabotRun) {
            return null;
        }

        return new ConditionObservation(
            new DependabotUpdateFailed(),
            $repository,
            ConditionState::ACTIVE,
            null,
            CarbonImmutable::instance($this->clock->now()),
        );
    }
}
