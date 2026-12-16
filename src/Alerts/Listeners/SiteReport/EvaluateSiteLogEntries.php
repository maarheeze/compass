<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Listeners\SiteReport;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\AlertType;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\Types\SiteLogEntryCritical;
use Maarheeze\Compass\Alerts\Types\SiteLogEntryNotice;
use Maarheeze\Compass\Alerts\Types\SiteLogEntryWarning;
use Maarheeze\Compass\Collections\ConditionObservationCollection;
use Maarheeze\Compass\Collector\Events\SiteLogEntryFound;
use Psr\Clock\ClockInterface;

readonly class EvaluateSiteLogEntries implements ShouldQueue
{
    public function __construct(
        private ClockInterface $clock,
        private QueueingDispatcher $dispatcher,
    ) {
    }

    public function handle(SiteLogEntryFound $siteLogEntryFound): void
    {
        $this->dispatcher->dispatch(new HandleConditionObservations(new ConditionObservationCollection([
            new ConditionObservation(
                $this->alertType($siteLogEntryFound->alertLevel),
                $siteLogEntryFound->siteReport->site,
                ConditionState::ACTIVE,
                null,
                CarbonImmutable::instance($this->clock->now()),
            ),
        ])));
    }

    private function alertType(AlertLevel $alertLevel): AlertType
    {
        return match ($alertLevel) {
            AlertLevel::CRITICAL => new SiteLogEntryCritical(),
            AlertLevel::NOTICE => new SiteLogEntryNotice(),
            AlertLevel::WARNING => new SiteLogEntryWarning(),
        };
    }
}
