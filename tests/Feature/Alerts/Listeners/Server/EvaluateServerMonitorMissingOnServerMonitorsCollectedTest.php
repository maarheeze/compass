<?php

declare(strict_types=1);

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Support\Testing\Fakes\BusFake;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\Listeners\Server\EvaluateServerMonitorMissingOnServerMonitorsCollected;
use Maarheeze\Compass\Alerts\Types\ServerMonitorMissing;
use Maarheeze\Compass\Collector\Events\ServerMonitorsCollected;
use Maarheeze\Compass\Models\Server;

test('handle observes the server whose monitors were collected', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $server = Server::factory()->create();

    $evaluateServerMonitorMissingOnServerMonitorsCollected = $this->application()->make(EvaluateServerMonitorMissingOnServerMonitorsCollected::class);
    $evaluateServerMonitorMissingOnServerMonitorsCollected->handle(new ServerMonitorsCollected($server));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($server): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($server): bool {
                return $conditionObservation->alertType instanceof ServerMonitorMissing
                    && $conditionObservation->subject === $server;
            });
        },
    );
});
