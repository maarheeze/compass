<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Listeners\Dependabot;

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Maarheeze\Compass\Alerts\DependabotCoverageEvaluator;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Collector\Events\PackageLockChanged;

readonly class EvaluateDependabotCoverageOnPackageLockChanged implements ShouldQueue
{
    public function __construct(
        private DependabotCoverageEvaluator $dependabotCoverageEvaluator,
        private QueueingDispatcher $dispatcher,
    ) {
    }

    public function handle(PackageLockChanged $packageLockChanged): void
    {
        $this->dispatcher->dispatch(new HandleConditionObservations(
            $this->dependabotCoverageEvaluator->conditionObservations($packageLockChanged->repository),
        ));
    }
}
