<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Listeners\Dependabot;

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Maarheeze\Compass\Alerts\DependabotNotAsRequiredEvaluator;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Collector\Events\PackageJsonChanged;

readonly class EvaluateDependabotNotAsRequiredOnPackageJsonChanged implements ShouldQueue
{
    public function __construct(
        private DependabotNotAsRequiredEvaluator $dependabotNotAsRequiredEvaluator,
        private QueueingDispatcher $dispatcher,
    ) {
    }

    public function handle(PackageJsonChanged $packageJsonChanged): void
    {
        $this->dispatcher->dispatch(new HandleConditionObservations(
            $this->dependabotNotAsRequiredEvaluator->conditionObservations($packageJsonChanged->repository),
        ));
    }
}
