<?php

declare(strict_types=1);

use Illuminate\Log\Context\Repository as Context;
use Maarheeze\Compass\Collector\CollectingFailed;
use Maarheeze\Compass\Collector\LockedJob;
use Maarheeze\Compass\Collector\RecordRunResult;
use Maarheeze\Compass\Collector\RequestBudgetExhausted;
use Maarheeze\Compass\Collector\RunRecorder;
use Maarheeze\Compass\Collector\RunResultStatus;
use Maarheeze\Compass\Collector\SiteEndpoint\Jobs\CheckSiteEndpoints;
use Maarheeze\Compass\Collector\SiteReports\Jobs\InspectSite;
use Maarheeze\Compass\Models\Run;
use Maarheeze\Compass\Models\RunResult;
use Maarheeze\Compass\Models\Site;

test('handle records a succeeded result of the subject in the run of the job', function (): void {
    $run = Run::factory()->create();
    $this->application()
        ->make(Context::class)
        ->add(RunRecorder::RUN_ID_CONTEXT_KEY, $run->id->toString());
    $site = Site::factory()->create();

    $recordRunResult = $this->application()->make(RecordRunResult::class);
    $recordRunResult->handle(new InspectSite($site, fake()->slug()), static function (): void {
    });

    $this->assertDatabaseHas(RunResult::class, [
        'run_id' => $run->id,
        'subject_type' => $site->getMorphClass(),
        'subject_id' => $site->id,
        'status' => RunResultStatus::SUCCEEDED,
        'messages' => json_encode([]),
    ]);
});

test('handle records a failed result of the subject with the messages of a provider failure', function (): void {
    $run = Run::factory()->create();
    $this->application()
        ->make(Context::class)
        ->add(RunRecorder::RUN_ID_CONTEXT_KEY, $run->id->toString());
    $site = Site::factory()->create();
    $providerFailure = new RuntimeException(fake()->sentence());
    $collectingFailed = CollectingFailed::fromThrowable($providerFailure);

    $recordRunResult = $this->application()->make(RecordRunResult::class);
    $recordRunResult->handle(new InspectSite($site, fake()->slug()), static function () use ($collectingFailed): void {
        throw $collectingFailed;
    });

    $this->assertDatabaseHas(RunResult::class, [
        'run_id' => $run->id,
        'subject_type' => $site->getMorphClass(),
        'subject_id' => $site->id,
        'status' => RunResultStatus::FAILED,
        'messages' => json_encode([$collectingFailed->getMessage(), $providerFailure->getMessage()]),
    ]);
});

test('handle passes an exception of a job that is not a provider failure on', function (): void {
    $run = Run::factory()->create();
    $this->application()
        ->make(Context::class)
        ->add(RunRecorder::RUN_ID_CONTEXT_KEY, $run->id->toString());

    $recordRunResult = $this->application()->make(RecordRunResult::class);
    $recordRunResult->handle(new InspectSite(Site::factory()->create(), fake()->slug()), static function (): void {
        throw new RuntimeException(fake()->sentence());
    });
})->throws(RuntimeException::class);

test('handle records nothing for a job that fails on an exception that is not a provider failure', function (): void {
    $run = Run::factory()->create();
    $this->application()
        ->make(Context::class)
        ->add(RunRecorder::RUN_ID_CONTEXT_KEY, $run->id->toString());

    $recordRunResult = $this->application()->make(RecordRunResult::class);

    expect(static function () use ($recordRunResult): void {
        $recordRunResult->handle(new InspectSite(Site::factory()->create(), fake()->slug()), static function (): void {
            throw new RuntimeException(fake()->sentence());
        });
    })
        ->toThrow(RuntimeException::class);
    $this->assertDatabaseEmpty(RunResult::class);
});

test('handle records nothing for a job that skips its subject', function (): void {
    $run = Run::factory()->create();
    $this->application()
        ->make(Context::class)
        ->add(RunRecorder::RUN_ID_CONTEXT_KEY, $run->id->toString());
    $missingSite = Site::factory()->create(['missing_at' => fake()->dateTime()]);

    $recordRunResult = $this->application()->make(RecordRunResult::class);
    $recordRunResult->handle(new InspectSite($missingSite, fake()->slug()), static function (): void {
    });

    $this->assertDatabaseEmpty(RunResult::class);
});

test('handle records nothing for a job without a subject', function (): void {
    $run = Run::factory()->create();
    $this->application()
        ->make(Context::class)
        ->add(RunRecorder::RUN_ID_CONTEXT_KEY, $run->id->toString());

    $recordRunResult = $this->application()->make(RecordRunResult::class);
    $recordRunResult->handle(new CheckSiteEndpoints(), static function (): void {
    });

    $this->assertDatabaseEmpty(RunResult::class);
});

test('handle runs the job', function (): void {
    $run = Run::factory()->create();
    $this->application()
        ->make(Context::class)
        ->add(RunRecorder::RUN_ID_CONTEXT_KEY, $run->id->toString());
    $inspectSite = new InspectSite(Site::factory()->create(), fake()->slug());
    $ranInspectSite = null;

    $recordRunResult = $this->application()->make(RecordRunResult::class);
    $recordRunResult->handle($inspectSite, static function (LockedJob $handledJob) use (&$ranInspectSite): void {
        $ranInspectSite = $handledJob;
    });

    expect($ranInspectSite)
        ->toBe($inspectSite);
});

test('handle records nothing for a job waiting for its request budget', function (): void {
    $run = Run::factory()->create();
    $this->application()
        ->make(Context::class)
        ->add(RunRecorder::RUN_ID_CONTEXT_KEY, $run->id->toString());

    $recordRunResult = $this->application()->make(RecordRunResult::class);

    expect(static function () use ($recordRunResult): void {
        $recordRunResult->handle(new InspectSite(Site::factory()->create(), fake()->slug()), static function (): void {
            throw new RequestBudgetExhausted(fake()->numberBetween(1, 60));
        });
    })
        ->toThrow(RequestBudgetExhausted::class);
    $this->assertDatabaseEmpty(RunResult::class);
});
