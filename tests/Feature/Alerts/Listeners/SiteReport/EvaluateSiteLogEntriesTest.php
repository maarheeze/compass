<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Support\Testing\Fakes\BusFake;
use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\Listeners\SiteReport\EvaluateSiteLogEntries;
use Maarheeze\Compass\Alerts\Types\SiteLogEntryCritical;
use Maarheeze\Compass\Alerts\Types\SiteLogEntryNotice;
use Maarheeze\Compass\Alerts\Types\SiteLogEntryWarning;
use Maarheeze\Compass\Collector\Events\SiteLogEntryFound;
use Maarheeze\Compass\Models\SiteReport;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

test('handle observes the site log entry of the level as active now', function (AlertLevel $alertLevel, string $alertTypeClass): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $siteReport = SiteReport::factory()->create();

    $evaluateSiteLogEntries = $this->application()->make(EvaluateSiteLogEntries::class);
    $evaluateSiteLogEntries->handle(new SiteLogEntryFound($siteReport, $alertLevel));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($alertTypeClass, $now, $siteReport): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($alertTypeClass, $now, $siteReport): bool {
                return $conditionObservation->alertType instanceof $alertTypeClass
                    && $conditionObservation->subject === $siteReport->site
                    && $conditionObservation->condition === ConditionState::ACTIVE
                    && $conditionObservation->observedAt->equalTo($now);
            });
        },
    );
})->with([
    'critical' => [AlertLevel::CRITICAL, SiteLogEntryCritical::class],
    'warning' => [AlertLevel::WARNING, SiteLogEntryWarning::class],
    'notice' => [AlertLevel::NOTICE, SiteLogEntryNotice::class],
]);
