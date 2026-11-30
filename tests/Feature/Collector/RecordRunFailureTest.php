<?php

declare(strict_types=1);

use Illuminate\Log\Context\Repository as Context;
use Maarheeze\Compass\Collector\CollectingFailed;
use Maarheeze\Compass\Collector\LockedJob;
use Maarheeze\Compass\Collector\RecordRunFailure;
use Maarheeze\Compass\Collector\RunRecorder;
use Maarheeze\Compass\Collector\SiteEndpoint\Jobs\CheckSiteEndpoints;
use Maarheeze\Compass\Collector\SiteReports\Jobs\InspectSite;
use Maarheeze\Compass\Models\Run;
use Maarheeze\Compass\Models\RunFailure;
use Maarheeze\Compass\Models\Site;

test('handle records the messages of a provider failure in the run of the job', function (): void {
    $run = Run::factory()->create();
    $this->application()
        ->make(Context::class)
        ->add(RunRecorder::RUN_ID_CONTEXT_KEY, $run->id->toString());
    $providerFailure = new RuntimeException(fake()->sentence());
    $collectingFailed = CollectingFailed::fromThrowable($providerFailure);

    $recordRunFailure = $this->application()->make(RecordRunFailure::class);
    $recordRunFailure->handle(new CheckSiteEndpoints(), static function () use ($collectingFailed): void {
        throw $collectingFailed;
    });

    $this->assertDatabaseHas(RunFailure::class, [
        'run_id' => $run->id,
        'messages' => json_encode([$collectingFailed->getMessage(), $providerFailure->getMessage()]),
    ]);
});

test('handle records the log context values of a provider failure in the order they were added', function (): void {
    $run = Run::factory()->create();
    $repositoryName = fake()->slug();
    $fileName = fake()->word();
    $context = $this->application()->make(Context::class);
    $context->add(RunRecorder::RUN_ID_CONTEXT_KEY, $run->id->toString());
    $context->add('repository', $repositoryName);
    $context->add('file', $fileName);

    $recordRunFailure = $this->application()->make(RecordRunFailure::class);
    $recordRunFailure->handle(new CheckSiteEndpoints(), static function (): void {
        throw CollectingFailed::fromThrowable(new RuntimeException(fake()->sentence()));
    });

    $this->assertDatabaseHas(RunFailure::class, [
        'run_id' => $run->id,
        'context' => json_encode([$repositoryName, $fileName]),
    ]);
});

test('handle passes an exception of a job that is not a provider failure on', function (): void {
    $run = Run::factory()->create();
    $this->application()
        ->make(Context::class)
        ->add(RunRecorder::RUN_ID_CONTEXT_KEY, $run->id->toString());

    $recordRunFailure = $this->application()->make(RecordRunFailure::class);
    $recordRunFailure->handle(new CheckSiteEndpoints(), static function (): void {
        throw new RuntimeException(fake()->sentence());
    });
})->throws(RuntimeException::class);

test('handle records nothing for a job that fails on an exception that is not a provider failure', function (): void {
    $run = Run::factory()->create();
    $this->application()
        ->make(Context::class)
        ->add(RunRecorder::RUN_ID_CONTEXT_KEY, $run->id->toString());

    $recordRunFailure = $this->application()->make(RecordRunFailure::class);

    expect(static function () use ($recordRunFailure): void {
        $recordRunFailure->handle(new CheckSiteEndpoints(), static function (): void {
            throw new RuntimeException(fake()->sentence());
        });
    })
        ->toThrow(RuntimeException::class);
    $this->assertDatabaseEmpty(RunFailure::class);
});

test('handle leaves a provider failure of a job of one subject to its run result', function (): void {
    $run = Run::factory()->create();
    $this->application()
        ->make(Context::class)
        ->add(RunRecorder::RUN_ID_CONTEXT_KEY, $run->id->toString());

    $recordRunFailure = $this->application()->make(RecordRunFailure::class);

    expect(static function () use ($recordRunFailure): void {
        $recordRunFailure->handle(new InspectSite(Site::factory()->create(), fake()->slug()), static function (): void {
            throw CollectingFailed::fromThrowable(new RuntimeException(fake()->sentence()));
        });
    })
        ->toThrow(CollectingFailed::class);
    $this->assertDatabaseEmpty(RunFailure::class);
});

test('handle records nothing for a job that succeeds', function (): void {
    $run = Run::factory()->create();
    $this->application()
        ->make(Context::class)
        ->add(RunRecorder::RUN_ID_CONTEXT_KEY, $run->id->toString());

    $recordRunFailure = $this->application()->make(RecordRunFailure::class);
    $recordRunFailure->handle(new CheckSiteEndpoints(), static function (): void {
    });

    $this->assertDatabaseEmpty(RunFailure::class);
});

test('handle runs the job', function (): void {
    $checkSiteEndpoints = new CheckSiteEndpoints();
    $ranCheckSiteEndpoints = null;

    $recordRunFailure = $this->application()->make(RecordRunFailure::class);
    $recordRunFailure->handle($checkSiteEndpoints, static function (LockedJob $handledJob) use (&$ranCheckSiteEndpoints): void {
        $ranCheckSiteEndpoints = $handledJob;
    });

    expect($ranCheckSiteEndpoints)
        ->toBe($checkSiteEndpoints);
});

test('handle runs a job of one subject', function (): void {
    $inspectSite = new InspectSite(Site::factory()->create(), fake()->slug());
    $ranInspectSite = null;

    $recordRunFailure = $this->application()->make(RecordRunFailure::class);
    $recordRunFailure->handle($inspectSite, static function (LockedJob $handledJob) use (&$ranInspectSite): void {
        $ranInspectSite = $handledJob;
    });

    expect($ranInspectSite)
        ->toBe($inspectSite);
});
