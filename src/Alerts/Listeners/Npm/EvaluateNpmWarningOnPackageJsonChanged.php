<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Listeners\Npm;

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\NpmWarningEvaluator;
use Maarheeze\Compass\Collector\Events\PackageJsonChanged;

readonly class EvaluateNpmWarningOnPackageJsonChanged implements ShouldQueue
{
    public function __construct(
        private NpmWarningEvaluator $npmWarningEvaluator,
        private QueueingDispatcher $dispatcher,
    ) {
    }

    public function handle(PackageJsonChanged $packageJsonChanged): void
    {
        $this->dispatcher->dispatch(new HandleConditionObservations(
            $this->npmWarningEvaluator->conditionObservations($packageJsonChanged->repository),
        ));
    }
}
