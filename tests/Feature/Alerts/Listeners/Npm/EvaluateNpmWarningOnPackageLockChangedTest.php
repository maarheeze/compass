<?php

declare(strict_types=1);

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Support\Testing\Fakes\BusFake;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\Listeners\Npm\EvaluateNpmWarningOnPackageLockChanged;
use Maarheeze\Compass\Alerts\Types\NpmWithoutLock;
use Maarheeze\Compass\Collector\Events\PackageLockChanged;
use Maarheeze\Compass\Models\Repository;

test('handle observes the changed repository', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $repository = Repository::factory()->create();

    $evaluateNpmWarningOnPackageLockChanged = $this->application()->make(EvaluateNpmWarningOnPackageLockChanged::class);
    $evaluateNpmWarningOnPackageLockChanged->handle(new PackageLockChanged($repository));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($repository): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($repository): bool {
                return $conditionObservation->alertType instanceof NpmWithoutLock
                    && $conditionObservation->subject instanceof Repository
                    && $conditionObservation->subject->is($repository);
            });
        },
    );
});
