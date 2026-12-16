<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Support\Testing\Fakes\BusFake;
use Maarheeze\Compass\Alerts\ConditionObservation;
use Maarheeze\Compass\Alerts\ConditionState;
use Maarheeze\Compass\Alerts\Jobs\HandleConditionObservations;
use Maarheeze\Compass\Alerts\Listeners\SiteReport\EvaluateSiteSchedulerNotRunning;
use Maarheeze\Compass\Alerts\Types\SiteSchedulerNotRunning;
use Maarheeze\Compass\Analyser\Processes\SchedulerHealth;
use Maarheeze\Compass\Collector\Events\SiteInspected;
use Maarheeze\Compass\Collector\SiteReports\SiteReportStatus;
use Maarheeze\Compass\Models\SiteReport;
use Maarheeze\Compass\Models\SiteScheduledTask;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

test('handle observes scheduler not running now for a site whose scheduler does not run', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $siteReport = SiteReport::factory()->create([
        'status' => SiteReportStatus::OK,
        'scheduler_reported' => true,
        'scheduler_last_ran_at' => null,
        'scheduler_grace_minutes' => fake()->numberBetween(1, 60),
    ]);
    SiteScheduledTask::factory()->create(['site_report_id' => $siteReport->id]);

    $evaluateSchedulerNotRunning = $this->application()->make(EvaluateSiteSchedulerNotRunning::class);
    $evaluateSchedulerNotRunning->handle(new SiteInspected($siteReport));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($now, $siteReport): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($now, $siteReport): bool {
                return $conditionObservation->alertType instanceof SiteSchedulerNotRunning
                    && $conditionObservation->subject === $siteReport->site
                    && $conditionObservation->condition === ConditionState::ACTIVE
                    && $conditionObservation->observedAt->equalTo($now);
            });
        },
    );
});

test('handle observes scheduler not running resolved now for a site whose scheduler runs', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $collectedAt = CarbonImmutable::instance(fake()->dateTime())->startOfSecond();
    $schedulerGraceMinutes = fake()->numberBetween(1, 60);
    $siteReport = SiteReport::factory()->create([
        'status' => SiteReportStatus::OK,
        'scheduler_reported' => true,
        'collected_at' => $collectedAt,
        'scheduler_last_ran_at' => $collectedAt->subSeconds(fake()->numberBetween(0, $schedulerGraceMinutes * 60)),
        'scheduler_grace_minutes' => $schedulerGraceMinutes,
    ]);
    SiteScheduledTask::factory()->create(['site_report_id' => $siteReport->id]);

    $evaluateSchedulerNotRunning = $this->application()->make(EvaluateSiteSchedulerNotRunning::class);
    $evaluateSchedulerNotRunning->handle(new SiteInspected($siteReport));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($now, $siteReport): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($now, $siteReport): bool {
                return $conditionObservation->alertType instanceof SiteSchedulerNotRunning
                    && $conditionObservation->subject === $siteReport->site
                    && $conditionObservation->condition === ConditionState::RESOLVED
                    && $conditionObservation->observedAt->equalTo($now);
            });
        },
    );
});

test('handle observes scheduler not running not applicable now for a site without scheduled tasks', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $siteReport = SiteReport::factory()->create([
        'status' => SiteReportStatus::OK,
        'scheduler_reported' => true,
    ]);

    $evaluateSchedulerNotRunning = $this->application()->make(EvaluateSiteSchedulerNotRunning::class);
    $evaluateSchedulerNotRunning->handle(new SiteInspected($siteReport));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations) use ($now, $siteReport): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation) use ($now, $siteReport): bool {
                return $conditionObservation->alertType instanceof SiteSchedulerNotRunning
                    && $conditionObservation->subject === $siteReport->site
                    && $conditionObservation->condition === ConditionState::NOT_APPLICABLE
                    && $conditionObservation->observedAt->equalTo($now);
            });
        },
    );
});

test('handle observes nothing for a site whose client did not report', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $siteReport = SiteReport::factory()->create([
        'status' => fake()->randomElement([
            SiteReportStatus::INCORRECT,
            SiteReportStatus::UNKNOWN,
            SiteReportStatus::UNAUTHORISED,
        ]),
    ]);
    SiteScheduledTask::factory()->create(['site_report_id' => $siteReport->id]);

    $evaluateSchedulerNotRunning = $this->application()->make(EvaluateSiteSchedulerNotRunning::class);
    $evaluateSchedulerNotRunning->handle(new SiteInspected($siteReport));

    $busFake->assertNotDispatched(HandleConditionObservations::class);
});

test('handle gives never ran as the reason for a site whose scheduler never ran', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $siteReport = SiteReport::factory()->create([
        'status' => SiteReportStatus::OK,
        'scheduler_reported' => true,
        'scheduler_last_ran_at' => null,
        'scheduler_grace_minutes' => fake()->numberBetween(1, 60),
    ]);
    SiteScheduledTask::factory()->create(['site_report_id' => $siteReport->id]);

    $evaluateSchedulerNotRunning = $this->application()->make(EvaluateSiteSchedulerNotRunning::class);
    $evaluateSchedulerNotRunning->handle(new SiteInspected($siteReport));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation): bool {
                return $conditionObservation->reason?->translationKey === SchedulerHealth::NEVER_RAN->labelKey()
                    && $conditionObservation->reason->value === null;
            });
        },
    );
});

test('handle gives overdue as the reason for a site whose scheduler last ran longer than its grace before the report', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $collectedAt = CarbonImmutable::instance(fake()->dateTime())->startOfSecond();
    $schedulerGraceMinutes = fake()->numberBetween(1, 60);
    $siteReport = SiteReport::factory()->create([
        'status' => SiteReportStatus::OK,
        'scheduler_reported' => true,
        'collected_at' => $collectedAt,
        'scheduler_last_ran_at' => $collectedAt->subSeconds($schedulerGraceMinutes * 60 + fake()->numberBetween(1, 3600)),
        'scheduler_grace_minutes' => $schedulerGraceMinutes,
    ]);
    SiteScheduledTask::factory()->create(['site_report_id' => $siteReport->id]);

    $evaluateSchedulerNotRunning = $this->application()->make(EvaluateSiteSchedulerNotRunning::class);
    $evaluateSchedulerNotRunning->handle(new SiteInspected($siteReport));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation): bool {
                return $conditionObservation->reason?->translationKey === SchedulerHealth::OVERDUE->labelKey()
                    && $conditionObservation->reason->value === null;
            });
        },
    );
});

test('handle gives no reason for a site whose scheduler runs', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $collectedAt = CarbonImmutable::instance(fake()->dateTime())->startOfSecond();
    $schedulerGraceMinutes = fake()->numberBetween(1, 60);
    $siteReport = SiteReport::factory()->create([
        'status' => SiteReportStatus::OK,
        'scheduler_reported' => true,
        'collected_at' => $collectedAt,
        'scheduler_last_ran_at' => $collectedAt->subSeconds(fake()->numberBetween(0, $schedulerGraceMinutes * 60)),
        'scheduler_grace_minutes' => $schedulerGraceMinutes,
    ]);
    SiteScheduledTask::factory()->create(['site_report_id' => $siteReport->id]);

    $evaluateSchedulerNotRunning = $this->application()->make(EvaluateSiteSchedulerNotRunning::class);
    $evaluateSchedulerNotRunning->handle(new SiteInspected($siteReport));

    $busFake->assertDispatched(
        HandleConditionObservations::class,
        static function (HandleConditionObservations $handleConditionObservations): bool {
            return $handleConditionObservations->conditionObservations->contains(static function (ConditionObservation $conditionObservation): bool {
                return $conditionObservation->reason === null;
            });
        },
    );
});
