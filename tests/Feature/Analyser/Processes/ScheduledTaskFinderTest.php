<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Analyser\Processes\ScheduledTaskFinder;
use Maarheeze\Compass\Collector\SiteReports\SiteReportStatus;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteReport;
use Maarheeze\Compass\Models\SiteScheduledTask;

test('scheduled tasks are the tasks of the report whose scheduler is judged', function (): void {
    $collectedAt = CarbonImmutable::instance(fake()->dateTime())->startOfSecond();
    $siteReport = SiteReport::factory()->create([
        'status' => SiteReportStatus::OK,
        'scheduler_reported' => true,
        'collected_at' => $collectedAt,
        'scheduler_last_ran_at' => $collectedAt,
        'scheduler_grace_minutes' => fake()->numberBetween(1, 60),
    ]);
    $siteScheduledTask = SiteScheduledTask::factory()->create(['site_report_id' => $siteReport->id]);

    $scheduledTaskFinder = $this->application()->make(ScheduledTaskFinder::class);
    $scheduledTasks = $scheduledTaskFinder->scheduledTasks($siteReport->site);

    expect($scheduledTasks->modelKeys())
        ->toEqual([$siteScheduledTask->getKey()]);
});

test('scheduled tasks leave out the tasks of a report that is not ok', function (): void {
    $siteReport = SiteReport::factory()->create([
        'status' => fake()->randomElement([
            SiteReportStatus::INCORRECT,
            SiteReportStatus::UNKNOWN,
            SiteReportStatus::UNAUTHORISED,
        ]),
    ]);
    SiteScheduledTask::factory()->create(['site_report_id' => $siteReport->id]);

    $scheduledTaskFinder = $this->application()->make(ScheduledTaskFinder::class);
    $scheduledTasks = $scheduledTaskFinder->scheduledTasks($siteReport->site);

    expect($scheduledTasks)
        ->toBeEmpty();
});

test('scheduled tasks are empty for a site without a report', function (): void {
    $site = Site::factory()->create();

    $scheduledTaskFinder = $this->application()->make(ScheduledTaskFinder::class);
    $scheduledTasks = $scheduledTaskFinder->scheduledTasks($site);

    expect($scheduledTasks)
        ->toBeEmpty();
});
