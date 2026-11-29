<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Listeners\Dependabot;

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Maarheeze\Compass\Alerts\DependabotUpdateFailedEvaluator;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Collections\ConditionObservationCollection;
use Maarheeze\Compass\Collector\Events\WorkflowRunsFailed;

readonly class EvaluateDependabotUpdateFailed implements ShouldQueue
{
    public function __construct(
        private DependabotUpdateFailedEvaluator $dependabotUpdateFailedEvaluator,
        private QueueingDispatcher $dispatcher,
    ) {
    }

    public function handle(WorkflowRunsFailed $workflowRunsFailed): void
    {
        $conditionObservation = $this->dependabotUpdateFailedEvaluator->conditionObservation(
            $workflowRunsFailed->repository,
            $workflowRunsFailed->failedWorkflowRuns,
        );

        if ($conditionObservation === null) {
            return;
        }

        $this->dispatcher->dispatch(new HandleConditionObservations(new ConditionObservationCollection([
            $conditionObservation,
        ])));
    }
}
