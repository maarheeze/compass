<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Listeners\Server;

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\ServerMonitorMissingEvaluator;
use Maarheeze\Compass\Collections\ConditionObservationCollection;
use Maarheeze\Compass\Collector\Events\ServerMonitorsCollected;

readonly class EvaluateServerMonitorMissingOnServerMonitorsCollected implements ShouldQueue
{
    public function __construct(
        private QueueingDispatcher $dispatcher,
        private ServerMonitorMissingEvaluator $serverMonitorMissingEvaluator,
    ) {
    }

    public function handle(ServerMonitorsCollected $serverMonitorsCollected): void
    {
        $this->dispatcher->dispatch(new HandleConditionObservations(new ConditionObservationCollection([
            $this->serverMonitorMissingEvaluator->conditionObservation($serverMonitorsCollected->server),
        ])));
    }
}
