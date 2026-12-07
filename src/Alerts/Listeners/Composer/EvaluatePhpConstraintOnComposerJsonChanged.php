<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Listeners\Composer;

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\PhpConstraintEvaluator;
use Maarheeze\Compass\Collections\ConditionObservationCollection;
use Maarheeze\Compass\Collector\Events\ComposerJsonChanged;

readonly class EvaluatePhpConstraintOnComposerJsonChanged implements ShouldQueue
{
    public function __construct(
        private QueueingDispatcher $dispatcher,
        private PhpConstraintEvaluator $phpConstraintEvaluator,
    ) {
    }

    public function handle(ComposerJsonChanged $composerJsonChanged): void
    {
        $repository = $composerJsonChanged->repository->load(['composerJson', 'sites']);

        $this->dispatcher->dispatch(new HandleConditionObservations(new ConditionObservationCollection([
            $this->phpConstraintEvaluator->conditionObservation($repository),
        ])));
    }
}
