<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Support\Testing\Fakes\BusFake;
use Maarheeze\Compass\Alerts\AlertReason;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\Listeners\SiteReport\EvaluateSiteReportNotAsRequired;
use Maarheeze\Compass\Alerts\Types\SiteReportNotAsRequired;
use Maarheeze\Compass\Collector\Events\SiteInspected;
use Maarheeze\Compass\Collector\SiteReports\SiteReportStatus;
use Maarheeze\Compass\Models\SiteReport;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

test('handle observes site report not as required active now with the status as reason', function (SiteReportStatus $siteReportStatus): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $siteReport = SiteReport::factory()->create(['status' => $siteReportStatus]);

    $evaluateSiteReportNotAsRequired = $this->application()->make(EvaluateSiteReportNotAsRequired::class);
    $evaluateSiteReportNotAsRequired->handle(new SiteInspected($siteReport));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($now, $siteReport, $siteReportStatus): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($now, $siteReport, $siteReportStatus): bool {
                return $conditionObservation->alertType instanceof SiteReportNotAsRequired
                    && $conditionObservation->subject === $siteReport
                    && $conditionObservation->condition === ConditionState::ACTIVE
                    && $conditionObservation->reason instanceof AlertReason
                    && $conditionObservation->reason->equals(new AlertReason($siteReportStatus->labelKey(), null))
                    && $conditionObservation->observedAt->equalTo($now);
            });
        },
    );
})->with([
    SiteReportStatus::INCORRECT,
    SiteReportStatus::UNAUTHORISED,
]);

test('handle observes site report not as required resolved now without a reason for any other status', function (SiteReportStatus $siteReportStatus): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $siteReport = SiteReport::factory()->create(['status' => $siteReportStatus]);

    $evaluateSiteReportNotAsRequired = $this->application()->make(EvaluateSiteReportNotAsRequired::class);
    $evaluateSiteReportNotAsRequired->handle(new SiteInspected($siteReport));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($now, $siteReport): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($now, $siteReport): bool {
                return $conditionObservation->alertType instanceof SiteReportNotAsRequired
                    && $conditionObservation->subject === $siteReport
                    && $conditionObservation->condition === ConditionState::RESOLVED
                    && $conditionObservation->reason === null
                    && $conditionObservation->observedAt->equalTo($now);
            });
        },
    );
})->with([
    SiteReportStatus::OK,
    SiteReportStatus::UNKNOWN,
]);
