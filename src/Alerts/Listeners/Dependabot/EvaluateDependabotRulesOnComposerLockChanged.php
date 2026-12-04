<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Listeners\Dependabot;

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Maarheeze\Compass\Alerts\DependabotRulesEvaluator;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Collector\Events\ComposerLockChanged;

readonly class EvaluateDependabotRulesOnComposerLockChanged implements ShouldQueue
{
    public function __construct(
        private DependabotRulesEvaluator $dependabotRulesEvaluator,
        private QueueingDispatcher $dispatcher,
    ) {
    }

    public function handle(ComposerLockChanged $composerLockChanged): void
    {
        $this->dispatcher->dispatch(new HandleConditionObservations(
            $this->dependabotRulesEvaluator->conditionObservations($composerLockChanged->repository),
        ));
    }
}
