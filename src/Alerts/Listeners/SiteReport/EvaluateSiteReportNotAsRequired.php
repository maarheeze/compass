<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Alerts\Listeners\SiteReport;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Maarheeze\Compass\Alerts\AlertReason;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\Types\SiteReportNotAsRequired;
use Maarheeze\Compass\Collections\ConditionObservationCollection;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Events\SiteInspected;
use Maarheeze\Compass\Collector\SiteReports\SiteReportStatus;
use Maarheeze\Compass\Models\SiteReport;
use Psr\Clock\ClockInterface;

readonly class EvaluateSiteReportNotAsRequired implements ShouldQueue
{
    public function __construct(
        private ClockInterface $clock,
        private CollectorLogger $collectorLogger,
        private QueueingDispatcher $dispatcher,
    ) {
    }

    public function handle(SiteInspected $siteInspected): void
    {
        $siteReport = $siteInspected->siteReport;
        $observedCondition = $this->observedCondition($siteReport);

        if ($observedCondition === ConditionState::ACTIVE) {
            $this->collectorLogger->debug('Site report not as required', [
                'site_report_id' => $siteReport->id,
                'status' => $siteReport->status->value,
            ]);
        }

        $this->dispatcher->dispatch(new HandleConditionObservations(new ConditionObservationCollection([
            new ConditionObservation(
                new SiteReportNotAsRequired(),
                $siteReport,
                $observedCondition,
                $this->reason($siteReport, $observedCondition),
                CarbonImmutable::instance($this->clock->now()),
            ),
        ])));
    }

    private function observedCondition(SiteReport $siteReport): ConditionState
    {
        return match ($siteReport->status) {
            SiteReportStatus::INCORRECT, SiteReportStatus::UNAUTHORISED => ConditionState::ACTIVE,
            SiteReportStatus::OK, SiteReportStatus::UNKNOWN => ConditionState::RESOLVED,
        };
    }

    private function reason(SiteReport $siteReport, ConditionState $observedCondition): ?AlertReason
    {
        if ($observedCondition !== ConditionState::ACTIVE) {
            return null;
        }

        return new AlertReason($siteReport->status->labelKey(), null);
    }
}
