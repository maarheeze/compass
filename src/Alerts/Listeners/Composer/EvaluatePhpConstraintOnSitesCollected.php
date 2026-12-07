<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Listeners\Composer;

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\PhpConstraintEvaluator;
use Maarheeze\Compass\Collections\ConditionObservationCollection;
use Maarheeze\Compass\Collector\Events\SitesCollected;
use Maarheeze\Compass\Models\Repository;

readonly class EvaluatePhpConstraintOnSitesCollected implements ShouldQueue
{
    public function __construct(
        private QueueingDispatcher $dispatcher,
        private PhpConstraintEvaluator $phpConstraintEvaluator,
    ) {
    }

    public function handle(SitesCollected $sitesCollected): void
    {
        $repositoryChunks = Repository::query()
            ->withSitesOfSource($sitesCollected->source)
            ->with(['composerJson', 'sites'])
            ->lazyById()
            ->chunk(100);

        foreach ($repositoryChunks as $repositories) {
            $this->dispatcher->dispatch(new HandleConditionObservations(new ConditionObservationCollection(
                $repositories->map($this->phpConstraintEvaluator->conditionObservation(...)),
            )));
        }
    }
}
