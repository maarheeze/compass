<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Bus\ChainedBatch;
use Illuminate\Bus\PendingBatch;
use Illuminate\Config\Repository;
use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Log\Logger;
use Illuminate\Log\LogManager;
use Illuminate\Support\Testing\Fakes\BatchFake;
use Illuminate\Support\Testing\Fakes\BusFake;
use Illuminate\Support\Testing\Fakes\EventFake;
use Maarheeze\Compass\Collector\CollectorType;
use Maarheeze\Compass\Collector\Events\RunStatusChanged;
use Maarheeze\Compass\Collector\QueuePriority;
use Maarheeze\Compass\Collector\RunRecorder;
use Maarheeze\Compass\Collector\Runs\FinishRun;
use Maarheeze\Compass\Collector\RunStatus;
use Maarheeze\Compass\Collector\SiteEndpoint\Jobs\CheckSiteEndpoints;
use Maarheeze\Compass\Collector\SiteReports\Jobs\InspectSite;
use Maarheeze\Compass\Collector\TaskType;
use Maarheeze\Compass\Models\Run;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteReport;
use Maarheeze\Uuid\Uuid;
use Monolog\Handler\TestHandler;
use Monolog\Logger as MonologLogger;
use Monolog\LogRecord;
use Psr\Log\LogLevel;
use Webmozart\Assert\Assert;

test('start collector chains the batch with the first job', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $runId = Uuid::generate();

    $runRecorder = $this->application()->make(RunRecorder::class);
    $runRecorder->startCollector(
        $runId,
        fake()->slug(),
        Assert::isInstanceOf(fake()->randomElement(CollectorType::cases()), CollectorType::class),
        new CheckSiteEndpoints(),
        Assert::isInstanceOf(fake()->randomElement(QueuePriority::cases()), QueuePriority::class),
    );

    $busFake->assertChained([
        $busFake->chainedBatch(static function (PendingBatch $pendingBatch): bool {
            return $pendingBatch->jobs->sole() instanceof CheckSiteEndpoints;
        }),
        FinishRun::class,
    ]);
});

test('start collector keeps the batch going when one of its jobs fails', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $runId = Uuid::generate();

    $runRecorder = $this->application()->make(RunRecorder::class);
    $runRecorder->startCollector(
        $runId,
        fake()->slug(),
        Assert::isInstanceOf(fake()->randomElement(CollectorType::cases()), CollectorType::class),
        new CheckSiteEndpoints(),
        Assert::isInstanceOf(fake()->randomElement(QueuePriority::cases()), QueuePriority::class),
    );

    $busFake->assertChained([
        $busFake->chainedBatch(static function (PendingBatch $pendingBatch): bool {
            return $pendingBatch->allowsFailures();
        }),
        FinishRun::class,
    ]);
});

test('start collector records the queued run of the collector of the source', function (): void {
    $this->application()->instance(QueueingDispatcher::class, new BusFake($this->application()->make(QueueingDispatcher::class)));
    $runId = Uuid::generate();
    $source = fake()->slug();
    $collectorType = Assert::isInstanceOf(fake()->randomElement(CollectorType::cases()), CollectorType::class);

    $runRecorder = $this->application()->make(RunRecorder::class);
    $runRecorder->startCollector(
        $runId,
        $source,
        $collectorType,
        new CheckSiteEndpoints(),
        Assert::isInstanceOf(fake()->randomElement(QueuePriority::cases()), QueuePriority::class),
    );

    $this->assertDatabaseHas(Run::class, [
        'id' => $runId,
        'source' => $source,
        'collector' => $collectorType,
        'status' => RunStatus::QUEUED,
        'batch_id' => null,
    ]);
});

test('start collector records the run as running with its batch when the batch is stored', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $runId = Uuid::generate();
    $batchFake = new BatchFake(fake()->uuid(), '', 1, 1, 0, [], [], CarbonImmutable::now());

    $runRecorder = $this->application()->make(RunRecorder::class);
    $runRecorder->startCollector(
        $runId,
        fake()->slug(),
        Assert::isInstanceOf(fake()->randomElement(CollectorType::cases()), CollectorType::class),
        new CheckSiteEndpoints(),
        Assert::isInstanceOf(fake()->randomElement(QueuePriority::cases()), QueuePriority::class),
    );
    $chainedBatch = Assert::isInstanceOf($busFake->dispatched(ChainedBatch::class)->sole(), ChainedBatch::class);
    $beforeCallback = Assert::isCallable($chainedBatch->toPendingBatch()->beforeCallbacks()[0]);
    $beforeCallback($batchFake);

    $this->assertDatabaseHas(Run::class, [
        'id' => $runId,
        'status' => RunStatus::RUNNING,
        'batch_id' => $batchFake->id,
    ]);
});

test('start collector broadcasts the running run when the batch is stored', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $runId = Uuid::generate();
    $batchFake = new BatchFake(fake()->uuid(), '', 1, 1, 0, [], [], CarbonImmutable::now());

    $runRecorder = $this->application()->make(RunRecorder::class);
    $runRecorder->startCollector(
        $runId,
        fake()->slug(),
        Assert::isInstanceOf(fake()->randomElement(CollectorType::cases()), CollectorType::class),
        new CheckSiteEndpoints(),
        Assert::isInstanceOf(fake()->randomElement(QueuePriority::cases()), QueuePriority::class),
    );
    $eventFake = new EventFake($this->application()->make(Dispatcher::class), [RunStatusChanged::class]);
    $this->application()->instance(Dispatcher::class, $eventFake);
    $chainedBatch = Assert::isInstanceOf($busFake->dispatched(ChainedBatch::class)->sole(), ChainedBatch::class);
    $beforeCallback = Assert::isCallable($chainedBatch->toPendingBatch()->beforeCallbacks()[0]);
    $beforeCallback($batchFake);

    $eventFake->assertDispatched(RunStatusChanged::class, static function (RunStatusChanged $runStatusChanged) use ($runId): bool {
        return $runStatusChanged->toastHtml !== null
            && str_contains($runStatusChanged->toastHtml, sprintf('data-compass-toast-id="%s"', $runId))
            && str_contains($runStatusChanged->toastHtml, 'data-compass-toast-stays-open');
    });
});

test('start collector finishes the run after the batch', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $runId = Uuid::generate();

    $runRecorder = $this->application()->make(RunRecorder::class);
    $runRecorder->startCollector(
        $runId,
        fake()->slug(),
        Assert::isInstanceOf(fake()->randomElement(CollectorType::cases()), CollectorType::class),
        new CheckSiteEndpoints(),
        Assert::isInstanceOf(fake()->randomElement(QueuePriority::cases()), QueuePriority::class),
    );

    $busFake->assertChained([
        ChainedBatch::class,
        static function (FinishRun $finishRun) use ($runId): bool {
            return $finishRun->runId->equals($runId);
        },
    ]);
});

test('start collector puts the batch on the queue of the priority', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $highQueue = fake()->slug();
    $this->setConfiguration('compass.high_queue', $highQueue);

    $runRecorder = $this->application()->make(RunRecorder::class);
    $runRecorder->startCollector(
        Uuid::generate(),
        fake()->slug(),
        Assert::isInstanceOf(fake()->randomElement(CollectorType::cases()), CollectorType::class),
        new CheckSiteEndpoints(),
        QueuePriority::HIGH,
    );

    $busFake->assertChained([
        $busFake->chainedBatch(static function (PendingBatch $pendingBatch) use ($highQueue): bool {
            return $pendingBatch->queue() === $highQueue;
        }),
        FinishRun::class,
    ]);
});

test('start collector finishes the run on the queue of the priority', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $highQueue = fake()->slug();
    $this->setConfiguration('compass.high_queue', $highQueue);

    $runRecorder = $this->application()->make(RunRecorder::class);
    $runRecorder->startCollector(
        Uuid::generate(),
        fake()->slug(),
        Assert::isInstanceOf(fake()->randomElement(CollectorType::cases()), CollectorType::class),
        new CheckSiteEndpoints(),
        QueuePriority::HIGH,
    );

    $chainQueue = Assert::isInstanceOf($busFake->dispatched(ChainedBatch::class)->sole(), ChainedBatch::class)->chainQueue;

    expect($chainQueue)
        ->toBe($highQueue);
});

test('start collector logs the start of the run with its run id in the log context', function (): void {
    $this->application()->instance(QueueingDispatcher::class, new BusFake($this->application()->make(QueueingDispatcher::class)));
    $channel = fake()->slug();
    $this->application()
        ->make(Repository::class)
        ->set(sprintf('logging.channels.%s', $channel), [
            'driver' => 'monolog',
            'handler' => TestHandler::class,
            'level' => LogLevel::DEBUG,
        ]);
    $this->setConfiguration('compass.log_channel', $channel);
    $runId = Uuid::generate();

    $runRecorder = $this->application()->make(RunRecorder::class);
    $runRecorder->startCollector(
        $runId,
        fake()->slug(),
        Assert::isInstanceOf(fake()->randomElement(CollectorType::cases()), CollectorType::class),
        new CheckSiteEndpoints(),
        Assert::isInstanceOf(fake()->randomElement(QueuePriority::cases()), QueuePriority::class),
    );

    $logger = Assert::isInstanceOf($this->application()
        ->make(LogManager::class)
        ->channel($channel), Logger::class);
    $monologLogger = Assert::isInstanceOf($logger->getLogger(), MonologLogger::class);
    $testHandler = Assert::isInstanceOf($monologLogger->getHandlers()[0], TestHandler::class);
    $hasLoggedRunStartWithRunId = $testHandler->hasInfoThatPasses(
        static function (LogRecord $logRecord) use ($runId): bool {
            return $logRecord->message === 'Run started' && $logRecord->extra['run_id'] === $runId->toString();
        },
    );

    expect($hasLoggedRunStartWithRunId)
        ->toBeTrue();
});

test('start site inspections records a queued site reports run with the site as its subject for each source with a site reports collector', function (): void {
    $this->application()->instance(QueueingDispatcher::class, new BusFake($this->application()->make(QueueingDispatcher::class)));
    $clientSources = [fake()->unique()->slug(), fake()->unique()->slug()];
    $this->setConfiguration('compass.sources', [
        $clientSources[0] => ['driver' => 'compass-client', 'path' => '/_compass'],
        $clientSources[1] => ['driver' => 'compass-client', 'path' => '/_compass'],
        fake()->unique()->slug() => ['driver' => fake()->slug()],
    ]);
    $site = Site::factory()->create();
    SiteReport::factory()->create(['site_id' => $site->id]);

    $runRecorder = $this->application()->make(RunRecorder::class);
    $runRecorder->startSiteInspections($site);

    $inspectedSources = Run::query()
        ->where('subject_type', $site->getMorphClass())
        ->where('subject_id', $site->id)
        ->where('collector', CollectorType::SITE_REPORTS)
        ->where('status', RunStatus::QUEUED)
        ->pluck('source');

    expect($inspectedSources->all())
        ->toEqualCanonicalizing($clientSources);
});

test('start site inspections starts nothing for a site without a report', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $this->setConfiguration('compass.sources', [
        fake()->slug() => ['driver' => 'compass-client', 'path' => '/_compass'],
    ]);

    $runRecorder = $this->application()->make(RunRecorder::class);
    $runRecorder->startSiteInspections(Site::factory()->create());

    $busFake->assertNothingDispatched();
});

test('start site inspections chains the batch of the inspection of the site for the client source before finishing the run', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => ['driver' => 'compass-client', 'path' => '/_compass'],
    ]);
    $site = Site::factory()->create();
    SiteReport::factory()->create(['site_id' => $site->id]);

    $runRecorder = $this->application()->make(RunRecorder::class);
    $runRecorder->startSiteInspections($site);

    $runId = Run::query()->sole()->id;
    $busFake->assertChained([
        $busFake->chainedBatch(static function (PendingBatch $pendingBatch) use ($site, $source): bool {
            $inspectSite = $pendingBatch->jobs->sole();

            return $inspectSite instanceof InspectSite
                && $inspectSite->site->id->equals($site->id)
                && $inspectSite->source === $source;
        }),
        static function (FinishRun $finishRun) use ($runId): bool {
            return $finishRun->runId->equals($runId);
        },
    ]);
});

test('start site inspections puts the batch on the high queue', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $highQueue = fake()->slug();
    $this->setConfiguration('compass.high_queue', $highQueue);
    $this->setConfiguration('compass.sources', [
        fake()->slug() => ['driver' => 'compass-client', 'path' => '/_compass'],
    ]);
    $site = Site::factory()->create();
    SiteReport::factory()->create(['site_id' => $site->id]);

    $runRecorder = $this->application()->make(RunRecorder::class);
    $runRecorder->startSiteInspections($site);

    $busFake->assertChained([
        $busFake->chainedBatch(static function (PendingBatch $pendingBatch) use ($highQueue): bool {
            return $pendingBatch->queue() === $highQueue;
        }),
        FinishRun::class,
    ]);
});

test('start task puts the batch of a medium priority on the default queue', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $this->setConfiguration('compass.high_queue', fake()->unique()->slug());
    $this->setConfiguration('compass.low_queue', fake()->unique()->slug());

    $runRecorder = $this->application()->make(RunRecorder::class);
    $runRecorder->startTask(
        Uuid::generate(),
        Assert::isInstanceOf(fake()->randomElement(TaskType::cases()), TaskType::class),
        new CheckSiteEndpoints(),
        QueuePriority::MEDIUM,
    );

    $busFake->assertChained([
        $busFake->chainedBatch(static function (PendingBatch $pendingBatch): bool {
            return $pendingBatch->queue() === null;
        }),
        FinishRun::class,
    ]);
});

test('start task puts the batch on the queue of the priority', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $highQueue = fake()->slug();
    $this->setConfiguration('compass.high_queue', $highQueue);

    $runRecorder = $this->application()->make(RunRecorder::class);
    $runRecorder->startTask(
        Uuid::generate(),
        Assert::isInstanceOf(fake()->randomElement(TaskType::cases()), TaskType::class),
        new CheckSiteEndpoints(),
        QueuePriority::HIGH,
    );

    $busFake->assertChained([
        $busFake->chainedBatch(static function (PendingBatch $pendingBatch) use ($highQueue): bool {
            return $pendingBatch->queue() === $highQueue;
        }),
        FinishRun::class,
    ]);
});

test('start task records the queued run of the task', function (): void {
    $this->application()->instance(QueueingDispatcher::class, new BusFake($this->application()->make(QueueingDispatcher::class)));
    $runId = Uuid::generate();
    $taskType = Assert::isInstanceOf(fake()->randomElement(TaskType::cases()), TaskType::class);

    $runRecorder = $this->application()->make(RunRecorder::class);
    $runRecorder->startTask($runId, $taskType, new CheckSiteEndpoints(), Assert::isInstanceOf(fake()->randomElement(QueuePriority::cases()), QueuePriority::class));

    $this->assertDatabaseHas(Run::class, [
        'id' => $runId,
        'source' => null,
        'collector' => null,
        'task' => $taskType,
        'status' => RunStatus::QUEUED,
    ]);
});

test('start task chains the batch of the first job before finishing the run', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $runId = Uuid::generate();

    $runRecorder = $this->application()->make(RunRecorder::class);
    $runRecorder->startTask(
        $runId,
        Assert::isInstanceOf(fake()->randomElement(TaskType::cases()), TaskType::class),
        new CheckSiteEndpoints(),
        Assert::isInstanceOf(fake()->randomElement(QueuePriority::cases()), QueuePriority::class),
    );

    $busFake->assertChained([
        $busFake->chainedBatch(static function (PendingBatch $pendingBatch): bool {
            return $pendingBatch->jobs->sole() instanceof CheckSiteEndpoints;
        }),
        static function (FinishRun $finishRun) use ($runId): bool {
            return $finishRun->runId->equals($runId);
        },
    ]);
});
