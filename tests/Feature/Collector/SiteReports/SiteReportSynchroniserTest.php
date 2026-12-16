<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Collector\SiteEndpoint\EndpointPath;
use Maarheeze\Compass\Collector\SiteReports\CollectedLastLoggedAt;
use Maarheeze\Compass\Collector\SiteReports\CollectedScheduledTask;
use Maarheeze\Compass\Collector\SiteReports\CollectedScheduler;
use Maarheeze\Compass\Collector\SiteReports\CollectedSiteEndpoint;
use Maarheeze\Compass\Collector\SiteReports\CollectedSiteReport;
use Maarheeze\Compass\Collector\SiteReports\SiteReportStatus;
use Maarheeze\Compass\Collector\SiteReports\SiteReportSynchroniser;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\SiteEndpoint;
use Maarheeze\Compass\Models\SiteReport;
use Maarheeze\Compass\Models\SiteScheduledTask;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

test('delete deletes the site report', function (): void {
    $siteReport = SiteReport::factory()->create();

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->delete($siteReport);

    $this->assertModelMissing($siteReport);
});

test('delete deletes the alerts of the site report', function (): void {
    $siteReport = SiteReport::factory()->create();
    $alert = Alert::factory()
        ->siteReportNotAsRequired()
        ->for($siteReport, 'subject')
        ->create();

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->delete($siteReport);

    $this->assertModelMissing($alert);
});

test('delete deletes the alerts of the endpoints of the site report', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();
    $alert = Alert::factory()
        ->siteEndpointDown()
        ->for($siteEndpoint, 'subject')
        ->create();

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->delete($siteEndpoint->siteReport);

    $this->assertModelMissing($alert);
});

test('delete deletes the scheduled tasks of the site report', function (): void {
    $siteScheduledTask = SiteScheduledTask::factory()->create();

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->delete($siteScheduledTask->siteReport);

    $this->assertModelMissing($siteScheduledTask);
});

test('store report stores what an ok client reported', function (): void {
    $siteReport = SiteReport::factory()->create();
    $collectedSiteReport = CollectedSiteReport::ok(fake()->boolean(), fake()->word(), fake()->company(), [], null, fake()->boolean(), fake()->slug(), new CollectedScheduler(null, []));

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->storeReport($siteReport, $collectedSiteReport, fake()->numberBetween(1, 60));

    $this->assertDatabaseHas(SiteReport::class, [
        'id' => $siteReport->id,
        'status' => SiteReportStatus::OK,
        'app_debug' => $collectedSiteReport->appDebug,
        'app_env' => $collectedSiteReport->appEnv,
        'app_name' => $collectedSiteReport->appName,
        'maintenance_mode' => $collectedSiteReport->maintenanceMode,
    ]);
});

test('store report stores the scheduler and the queue driver an ok client reported', function (): void {
    $siteReport = SiteReport::factory()->create();
    $schedulerLastRanAt = CarbonImmutable::instance(fake()->dateTime())->startOfSecond();
    $collectedSiteReport = CollectedSiteReport::ok(
        fake()->boolean(),
        fake()->word(),
        fake()->company(),
        [],
        null,
        fake()->boolean(),
        fake()->slug(),
        new CollectedScheduler($schedulerLastRanAt, []),
    );

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->storeReport($siteReport, $collectedSiteReport, fake()->numberBetween(1, 60));

    $this->assertDatabaseHas(SiteReport::class, [
        'id' => $siteReport->id,
        'queue_driver' => $collectedSiteReport->queueDriver,
        'scheduler_last_ran_at' => $schedulerLastRanAt,
    ]);
});

test('store report stores the scheduler grace minutes on the report', function (CollectedSiteReport $collectedSiteReport): void {
    $siteReport = SiteReport::factory()->create();
    $schedulerGraceMinutes = fake()->numberBetween(1, 60);

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->storeReport($siteReport, $collectedSiteReport, $schedulerGraceMinutes);

    $this->assertDatabaseHas(SiteReport::class, [
        'id' => $siteReport->id,
        'scheduler_grace_minutes' => $schedulerGraceMinutes,
    ]);
})->with([
    'ok' => function (): CollectedSiteReport {
        return CollectedSiteReport::ok(fake()->boolean(), fake()->word(), fake()->company(), [], null, fake()->boolean(), fake()->slug(), new CollectedScheduler(null, []));
    },
    'incorrect' => function (): CollectedSiteReport {
        return CollectedSiteReport::incorrect();
    },
]);

test('store report stores the scheduled tasks an ok client reported', function (): void {
    $siteReport = SiteReport::factory()->create();
    $collectedScheduledTask = new CollectedScheduledTask(
        sprintf('php artisan %s', fake()->slug()),
        sprintf('%d * * * *', fake()->numberBetween(0, 59)),
    );
    $collectedSiteReport = CollectedSiteReport::ok(
        fake()->boolean(),
        fake()->word(),
        fake()->company(),
        [],
        null,
        fake()->boolean(),
        fake()->slug(),
        new CollectedScheduler(null, [$collectedScheduledTask]),
    );

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->storeReport($siteReport, $collectedSiteReport, fake()->numberBetween(1, 60));

    $this->assertDatabaseHas(SiteScheduledTask::class, [
        'site_report_id' => $siteReport->id,
        'command' => $collectedScheduledTask->command,
        'expression' => $collectedScheduledTask->expression,
    ]);
});

test('store report deletes a scheduled task the client no longer reports', function (): void {
    $siteScheduledTask = SiteScheduledTask::factory()->create();
    $collectedSiteReport = CollectedSiteReport::ok(fake()->boolean(), fake()->word(), fake()->company(), [], null, fake()->boolean(), fake()->slug(), new CollectedScheduler(null, []));

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->storeReport($siteScheduledTask->siteReport, $collectedSiteReport, fake()->numberBetween(1, 60));

    $this->assertModelMissing($siteScheduledTask);
});

test('store report keeps the scheduled tasks of a client that did not report its scheduler', function (): void {
    $siteScheduledTask = SiteScheduledTask::factory()->create();
    $collectedSiteReport = CollectedSiteReport::ok(fake()->boolean(), fake()->word(), fake()->company(), [], null, fake()->boolean(), fake()->slug(), null);

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->storeReport($siteScheduledTask->siteReport, $collectedSiteReport, fake()->numberBetween(1, 60));

    $this->assertModelExists($siteScheduledTask);
});

test('store report stores whether the client reported its scheduler', function (
    CollectedSiteReport $collectedSiteReport,
    bool $schedulerReported,
): void {
    $siteReport = SiteReport::factory()->create();

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->storeReport($siteReport, $collectedSiteReport, fake()->numberBetween(1, 60));

    $this->assertDatabaseHas(SiteReport::class, [
        'id' => $siteReport->id,
        'scheduler_reported' => $schedulerReported,
    ]);
})->with([
    'reported' => [
        function (): CollectedSiteReport {
            return CollectedSiteReport::ok(null, null, null, null, null, null, null, new CollectedScheduler(null, []));
        },
        true,
    ],
    'not reported' => [
        function (): CollectedSiteReport {
            return CollectedSiteReport::ok(null, null, null, null, null, null, null, null);
        },
        false,
    ],
]);

test('store report stores the last logged moments an ok client reported', function (): void {
    $siteReport = SiteReport::factory()->create();
    $criticalLastLoggedAt = CarbonImmutable::instance(fake()->dateTime())->startOfSecond();
    $noticeLastLoggedAt = CarbonImmutable::instance(fake()->dateTime())->startOfSecond();
    $collectedSiteReport = CollectedSiteReport::ok(
        null,
        null,
        null,
        null,
        new CollectedLastLoggedAt($criticalLastLoggedAt, $noticeLastLoggedAt, null),
        null,
        null,
        null,
    );

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->storeReport($siteReport, $collectedSiteReport, fake()->numberBetween(1, 60));

    $this->assertDatabaseHas(SiteReport::class, [
        'id' => $siteReport->id,
        'critical_last_logged_at' => $criticalLastLoggedAt,
        'notice_last_logged_at' => $noticeLastLoggedAt,
        'warning_last_logged_at' => null,
    ]);
});

test('store report keeps the last logged moments of a client that did not report them', function (): void {
    $criticalLastLoggedAt = CarbonImmutable::instance(fake()->dateTime())->startOfSecond();
    $siteReport = SiteReport::factory()->create(['critical_last_logged_at' => $criticalLastLoggedAt]);
    $collectedSiteReport = CollectedSiteReport::ok(null, null, null, null, null, null, null, null);

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->storeReport($siteReport, $collectedSiteReport, fake()->numberBetween(1, 60));

    $this->assertDatabaseHas(SiteReport::class, [
        'id' => $siteReport->id,
        'critical_last_logged_at' => $criticalLastLoggedAt,
    ]);
});

test('store report stamps the report with the moment it was collected', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $siteReport = SiteReport::factory()->create();
    $collectedSiteReport = CollectedSiteReport::ok(fake()->boolean(), fake()->word(), fake()->company(), [], null, fake()->boolean(), fake()->slug(), new CollectedScheduler(null, []));

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->storeReport($siteReport, $collectedSiteReport, fake()->numberBetween(1, 60));

    $this->assertDatabaseHas(SiteReport::class, [
        'id' => $siteReport->id,
        'collected_at' => $now,
    ]);
});

test('store report stores a site report not stored yet', function (CollectedSiteReport $collectedSiteReport): void {
    $siteReport = SiteReport::factory()->make();

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->storeReport($siteReport, $collectedSiteReport, fake()->numberBetween(1, 60));

    $this->assertDatabaseHas(SiteReport::class, [
        'site_id' => $siteReport->site_id,
        'status' => $collectedSiteReport->status,
    ]);
})->with([
    'ok' => function (): CollectedSiteReport {
        return CollectedSiteReport::ok(fake()->boolean(), fake()->word(), fake()->company(), [], null, fake()->boolean(), fake()->slug(), new CollectedScheduler(null, []));
    },
    'unauthorised' => function (): CollectedSiteReport {
        return CollectedSiteReport::unauthorised();
    },
]);

test('store report stores the reported endpoints', function (): void {
    $siteReport = SiteReport::factory()->create();
    $collectedSiteEndpoint = new CollectedSiteEndpoint(
        new EndpointPath(sprintf('/%s', fake()->slug())),
        fake()->numberBetween(1, 60),
    );
    $collectedSiteReport = CollectedSiteReport::ok(fake()->boolean(), fake()->word(), fake()->company(), [$collectedSiteEndpoint], null, fake()->boolean(), fake()->slug(), new CollectedScheduler(null, []));

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->storeReport($siteReport, $collectedSiteReport, fake()->numberBetween(1, 60));

    $this->assertDatabaseHas(SiteEndpoint::class, [
        'site_report_id' => $siteReport->id,
        'path' => $collectedSiteEndpoint->path,
        'frequency_minutes' => $collectedSiteEndpoint->frequencyMinutes,
    ]);
});

test('store report stores the reported frequency of an endpoint that is still reported', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();
    $frequencyMinutes = fake()->numberBetween(1, 60);
    $collectedSiteReport = CollectedSiteReport::ok(fake()->boolean(), fake()->word(), fake()->company(), [
        new CollectedSiteEndpoint($siteEndpoint->path, $frequencyMinutes),
    ], null, fake()->boolean(), fake()->slug(), new CollectedScheduler(null, []));

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->storeReport($siteEndpoint->siteReport, $collectedSiteReport, fake()->numberBetween(1, 60));

    $this->assertDatabaseHas(SiteEndpoint::class, [
        'id' => $siteEndpoint->id,
        'frequency_minutes' => $frequencyMinutes,
    ]);
});

test('store report makes a new endpoint due at once', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $siteReport = SiteReport::factory()->create();
    $collectedSiteEndpoint = new CollectedSiteEndpoint(
        new EndpointPath(sprintf('/%s', fake()->slug())),
        fake()->numberBetween(1, 60),
    );
    $collectedSiteReport = CollectedSiteReport::ok(fake()->boolean(), fake()->word(), fake()->company(), [$collectedSiteEndpoint], null, fake()->boolean(), fake()->slug(), new CollectedScheduler(null, []));

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->storeReport($siteReport, $collectedSiteReport, fake()->numberBetween(1, 60));

    $this->assertDatabaseHas(SiteEndpoint::class, [
        'site_report_id' => $siteReport->id,
        'path' => $collectedSiteEndpoint->path,
        'due_at' => $now,
    ]);
});

test('store report makes an endpoint whose frequency changed due at once', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $siteEndpoint = SiteEndpoint::factory()->create([
        'frequency_minutes' => fake()->numberBetween(1, 30),
        'due_at' => $now->addMinutes(fake()->numberBetween(1, 60)),
    ]);
    $collectedSiteReport = CollectedSiteReport::ok(fake()->boolean(), fake()->word(), fake()->company(), [
        new CollectedSiteEndpoint($siteEndpoint->path, fake()->numberBetween(31, 60)),
    ], null, fake()->boolean(), fake()->slug(), new CollectedScheduler(null, []));

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->storeReport($siteEndpoint->siteReport, $collectedSiteReport, fake()->numberBetween(1, 60));

    $this->assertDatabaseHas(SiteEndpoint::class, [
        'id' => $siteEndpoint->id,
        'due_at' => $now,
    ]);
});

test('store report keeps the due time of an endpoint whose frequency did not change', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();
    $collectedSiteReport = CollectedSiteReport::ok(fake()->boolean(), fake()->word(), fake()->company(), [
        new CollectedSiteEndpoint($siteEndpoint->path, $siteEndpoint->frequency_minutes),
    ], null, fake()->boolean(), fake()->slug(), new CollectedScheduler(null, []));

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->storeReport($siteEndpoint->siteReport, $collectedSiteReport, fake()->numberBetween(1, 60));

    $this->assertDatabaseHas(SiteEndpoint::class, [
        'id' => $siteEndpoint->id,
        'due_at' => $siteEndpoint->due_at,
    ]);
});

test('store report keeps the endpoints that are still reported', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();
    $collectedSiteReport = CollectedSiteReport::ok(fake()->boolean(), fake()->word(), fake()->company(), [
        new CollectedSiteEndpoint($siteEndpoint->path, fake()->numberBetween(1, 60)),
    ], null, fake()->boolean(), fake()->slug(), new CollectedScheduler(null, []));

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->storeReport($siteEndpoint->siteReport, $collectedSiteReport, fake()->numberBetween(1, 60));

    $this->assertModelExists($siteEndpoint);
});

test('store report deletes the endpoints that are no longer reported', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();
    $collectedSiteReport = CollectedSiteReport::ok(fake()->boolean(), fake()->word(), fake()->company(), [], null, fake()->boolean(), fake()->slug(), new CollectedScheduler(null, []));

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->storeReport($siteEndpoint->siteReport, $collectedSiteReport, fake()->numberBetween(1, 60));

    $this->assertModelMissing($siteEndpoint);
});

test('store report keeps the endpoints of a client that did not report them', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();
    $collectedSiteReport = CollectedSiteReport::ok(fake()->boolean(), fake()->word(), fake()->company(), null, null, fake()->boolean(), fake()->slug(), new CollectedScheduler(null, []));

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->storeReport($siteEndpoint->siteReport, $collectedSiteReport, fake()->numberBetween(1, 60));

    $this->assertModelExists($siteEndpoint);
});

test('store report deletes the alerts of the endpoints that are no longer reported', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();
    $alert = Alert::factory()
        ->siteEndpointDown()
        ->for($siteEndpoint, 'subject')
        ->create();
    $collectedSiteReport = CollectedSiteReport::ok(fake()->boolean(), fake()->word(), fake()->company(), [], null, fake()->boolean(), fake()->slug(), new CollectedScheduler(null, []));

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->storeReport($siteEndpoint->siteReport, $collectedSiteReport, fake()->numberBetween(1, 60));

    $this->assertModelMissing($alert);
});

test('store report keeps the alerts of the endpoints that are still reported', function (): void {
    $siteEndpoint = SiteEndpoint::factory()->create();
    $alert = Alert::factory()
        ->siteEndpointDown()
        ->for($siteEndpoint, 'subject')
        ->create();
    $collectedSiteReport = CollectedSiteReport::ok(fake()->boolean(), fake()->word(), fake()->company(), [
        new CollectedSiteEndpoint($siteEndpoint->path, fake()->numberBetween(1, 60)),
    ], null, fake()->boolean(), fake()->slug(), new CollectedScheduler(null, []));

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->storeReport($siteEndpoint->siteReport, $collectedSiteReport, fake()->numberBetween(1, 60));

    $this->assertModelExists($alert);
});

test('store report stores the status of an answer that is not ok', function (
    CollectedSiteReport $collectedSiteReport,
    SiteReportStatus $siteReportStatus,
): void {
    $siteReport = SiteReport::factory()->create();

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->storeReport($siteReport, $collectedSiteReport, fake()->numberBetween(1, 60));

    $this->assertDatabaseHas(SiteReport::class, [
        'id' => $siteReport->id,
        'status' => $siteReportStatus,
    ]);
})->with([
    'incorrect' => [CollectedSiteReport::incorrect(), SiteReportStatus::INCORRECT],
    'unauthorised' => [CollectedSiteReport::unauthorised(), SiteReportStatus::UNAUTHORISED],
    'unknown' => [CollectedSiteReport::unknown(), SiteReportStatus::UNKNOWN],
]);

test('store report clears the report of an answer that is not ok', function (CollectedSiteReport $collectedSiteReport): void {
    $siteReport = SiteReport::factory()->create([
        'app_debug' => fake()->boolean(),
        'app_env' => fake()->word(),
        'app_name' => fake()->company(),
        'maintenance_mode' => fake()->boolean(),
    ]);

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->storeReport($siteReport, $collectedSiteReport, fake()->numberBetween(1, 60));

    $this->assertDatabaseHas(SiteReport::class, [
        'id' => $siteReport->id,
        'app_debug' => null,
        'app_env' => null,
        'app_name' => null,
        'maintenance_mode' => null,
    ]);
})->with([
    'incorrect' => [CollectedSiteReport::incorrect()],
    'unauthorised' => [CollectedSiteReport::unauthorised()],
    'unknown' => [CollectedSiteReport::unknown()],
]);

test('store report keeps the endpoints of an answer that is not ok', function (CollectedSiteReport $collectedSiteReport): void {
    $siteEndpoint = SiteEndpoint::factory()->create();

    $siteReportSynchroniser = $this->application()->make(SiteReportSynchroniser::class);
    $siteReportSynchroniser->storeReport($siteEndpoint->siteReport, $collectedSiteReport, fake()->numberBetween(1, 60));

    $this->assertModelExists($siteEndpoint);
})->with([
    'incorrect' => [CollectedSiteReport::incorrect()],
    'unauthorised' => [CollectedSiteReport::unauthorised()],
    'unknown' => [CollectedSiteReport::unknown()],
]);
