<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Listeners\Dependabot;

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Maarheeze\Compass\Alerts\DependabotSecurityUpdatesOffEvaluator;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Collections\ConditionObservationCollection;
use Maarheeze\Compass\Collector\Events\DependabotSecurityUpdatesCollected;

readonly class EvaluateDependabotSecurityUpdatesOff implements ShouldQueue
{
    public function __construct(
        private DependabotSecurityUpdatesOffEvaluator $dependabotSecurityUpdatesOffEvaluator,
        private QueueingDispatcher $dispatcher,
    ) {
    }

    public function handle(DependabotSecurityUpdatesCollected $dependabotSecurityUpdatesCollected): void
    {
        $conditionObservation = $this->dependabotSecurityUpdatesOffEvaluator->conditionObservation(
            $dependabotSecurityUpdatesCollected->repository,
        );

        if ($conditionObservation === null) {
            return;
        }

        $this->dispatcher->dispatch(new HandleConditionObservations(new ConditionObservationCollection([
            $conditionObservation,
        ])));
    }
}
