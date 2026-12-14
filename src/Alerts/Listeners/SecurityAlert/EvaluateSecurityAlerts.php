<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Listeners\SecurityAlert;

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\SecurityAlertEvaluator;
use Maarheeze\Compass\Collections\ConditionObservationCollection;
use Maarheeze\Compass\Collector\Events\SecurityAlertsCollected;
use Maarheeze\Compass\Models\SecurityAlert;

readonly class EvaluateSecurityAlerts implements ShouldQueue
{
    public function __construct(
        private QueueingDispatcher $dispatcher,
        private SecurityAlertEvaluator $securityAlertEvaluator,
    ) {
    }

    public function handle(SecurityAlertsCollected $securityAlertsCollected): void
    {
        $securityAlertChunks = SecurityAlert::query()
            ->ofSource($securityAlertsCollected->source)
            ->linkedToRepository()
            ->lazyById()
            ->chunk(50);

        foreach ($securityAlertChunks as $securityAlerts) {
            $this->dispatcher->dispatch(new HandleConditionObservations(new ConditionObservationCollection(
                $securityAlerts->flatMap($this->securityAlertEvaluator->conditionObservations(...)),
            )));
        }
    }
}
