<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Listeners\Dependabot;

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Maarheeze\Compass\Alerts\DependabotNotAsRequiredEvaluator;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Collections\ConditionObservationCollection;
use Maarheeze\Compass\Collector\Events\RepositoriesCollected;
use Maarheeze\Compass\Models\Repository;

readonly class EvaluateDependabotNotAsRequiredOnRepositoriesCollected implements ShouldQueue
{
    public function __construct(
        private DependabotNotAsRequiredEvaluator $dependabotNotAsRequiredEvaluator,
        private QueueingDispatcher $dispatcher,
    ) {
    }

    public function handle(RepositoriesCollected $repositoriesCollected): void
    {
        $repositoryChunks = Repository::query()
            ->ofSource($repositoriesCollected->source)
            ->lazyById()
            ->chunk(100);

        foreach ($repositoryChunks as $repositories) {
            $conditionObservations = new ConditionObservationCollection();

            foreach ($repositories as $repository) {
                $conditionObservations = $conditionObservations->merge(
                    $this->dependabotNotAsRequiredEvaluator->conditionObservations($repository),
                );
            }

            $this->dispatcher->dispatch(new HandleConditionObservations($conditionObservations));
        }
    }
}
