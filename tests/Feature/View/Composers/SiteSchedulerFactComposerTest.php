<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Maarheeze\Compass\Analyser\Processes\SchedulerHealth;
use Maarheeze\Compass\Collector\SiteReports\SiteReportStatus;
use Maarheeze\Compass\Models\SiteReport;
use Maarheeze\Compass\Models\SiteScheduledTask;
use Maarheeze\Compass\View\Composers\SiteSchedulerFactComposer;

test('scheduler health is the health of the scheduler of the report', function (): void {
    $siteReport = SiteReport::factory()->create([
        'status' => SiteReportStatus::OK,
        'scheduler_reported' => true,
    ]);

    $siteSchedulerFactComposer = $this->application()->make(SiteSchedulerFactComposer::class);
    $siteSchedulerFactView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.site-scheduler-fact', ['siteReport' => $siteReport]);
    $siteSchedulerFactComposer->compose($siteSchedulerFactView);

    expect($siteSchedulerFactView->getData()['schedulerHealth'])
        ->toBe(SchedulerHealth::NO_TASKS);
});

test('scheduled task count is the number of tasks of a report whose scheduler is judged', function (): void {
    $collectedAt = CarbonImmutable::instance(fake()->dateTime())->startOfSecond();
    $siteReport = SiteReport::factory()->create([
        'status' => SiteReportStatus::OK,
        'scheduler_reported' => true,
        'collected_at' => $collectedAt,
        'scheduler_last_ran_at' => $collectedAt,
        'scheduler_grace_minutes' => fake()->numberBetween(1, 60),
    ]);
    $scheduledTaskCount = fake()->numberBetween(1, 5);
    SiteScheduledTask::factory()
        ->count($scheduledTaskCount)
        ->create(['site_report_id' => $siteReport->id]);

    $siteSchedulerFactComposer = $this->application()->make(SiteSchedulerFactComposer::class);
    $siteSchedulerFactView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.site-scheduler-fact', ['siteReport' => $siteReport]);
    $siteSchedulerFactComposer->compose($siteSchedulerFactView);

    expect($siteSchedulerFactView->getData()['scheduledTaskCount'])
        ->toBe($scheduledTaskCount);
});

test('scheduled task count is null for a report that is not ok', function (): void {
    $siteReport = SiteReport::factory()->create([
        'status' => fake()->randomElement([
            SiteReportStatus::INCORRECT,
            SiteReportStatus::UNKNOWN,
            SiteReportStatus::UNAUTHORISED,
        ]),
    ]);
    SiteScheduledTask::factory()->create(['site_report_id' => $siteReport->id]);

    $siteSchedulerFactComposer = $this->application()->make(SiteSchedulerFactComposer::class);
    $siteSchedulerFactView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.site-scheduler-fact', ['siteReport' => $siteReport]);
    $siteSchedulerFactComposer->compose($siteSchedulerFactView);

    expect($siteSchedulerFactView->getData()['scheduledTaskCount'])
        ->toBeNull();
});
