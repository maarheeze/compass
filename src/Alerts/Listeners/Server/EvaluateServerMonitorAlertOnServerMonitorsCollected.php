<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Listeners\Server;

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\ServerMonitorAlertEvaluator;
use Maarheeze\Compass\Collections\ConditionObservationCollection;
use Maarheeze\Compass\Collector\Events\ServerMonitorsCollected;

readonly class EvaluateServerMonitorAlertOnServerMonitorsCollected implements ShouldQueue
{
    public function __construct(
        private QueueingDispatcher $dispatcher,
        private ServerMonitorAlertEvaluator $serverMonitorAlertEvaluator,
    ) {
    }

    public function handle(ServerMonitorsCollected $serverMonitorsCollected): void
    {
        $conditionObservation = $this->serverMonitorAlertEvaluator->conditionObservation($serverMonitorsCollected->server);

        if ($conditionObservation === null) {
            return;
        }

        $this->dispatcher->dispatch(new HandleConditionObservations(new ConditionObservationCollection([
            $conditionObservation,
        ])));
    }
}
