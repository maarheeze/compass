<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Listeners\Dependabot;

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Maarheeze\Compass\Alerts\DependabotRulesEvaluator;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Collector\Events\PackageJsonChanged;

readonly class EvaluateDependabotRulesOnPackageJsonChanged implements ShouldQueue
{
    public function __construct(
        private DependabotRulesEvaluator $dependabotRulesEvaluator,
        private QueueingDispatcher $dispatcher,
    ) {
    }

    public function handle(PackageJsonChanged $packageJsonChanged): void
    {
        $this->dispatcher->dispatch(new HandleConditionObservations(
            $this->dependabotRulesEvaluator->conditionObservations($packageJsonChanged->repository),
        ));
    }
}
