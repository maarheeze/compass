<?php

declare(strict_types=1);

use Illuminate\Bus\PendingBatch;
use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Support\Testing\Fakes\BusFake;
use Illuminate\Testing\PendingCommand;
use Maarheeze\Compass\Collector\Memberships\Jobs\CheckMemberships;
use Maarheeze\Compass\Collector\Runs\FinishRun;
use Maarheeze\Compass\Collector\TaskType;
use Maarheeze\Compass\Console\CheckMembershipsCommand;
use Maarheeze\Compass\Models\Run;
use Webmozart\Assert\Assert;

test('handle starts a run of the memberships task', function (): void {
    $this->application()->instance(QueueingDispatcher::class, new BusFake($this->application()->make(QueueingDispatcher::class)));

    $pendingCommand = Assert::isInstanceOf($this->artisan(CheckMembershipsCommand::class), PendingCommand::class);
    $pendingCommand->run();

    $this->assertDatabaseHas(Run::class, [
        'source' => null,
        'task' => TaskType::MEMBERSHIPS,
    ]);
});

test('handle runs the membership checks', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);

    $pendingCommand = Assert::isInstanceOf($this->artisan(CheckMembershipsCommand::class), PendingCommand::class);
    $pendingCommand->run();

    $busFake->assertChained([
        $busFake->chainedBatch(static function (PendingBatch $pendingBatch): bool {
            return $pendingBatch->jobs->sole() instanceof CheckMemberships;
        }),
        FinishRun::class,
    ]);
});

test('handle puts the run on the queue of the priority', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    $highQueue = fake()->slug();
    $this->setConfiguration('compass.high_queue', $highQueue);

    $pendingCommand = Assert::isInstanceOf($this->artisan(CheckMembershipsCommand::class, ['--priority' => 'high']), PendingCommand::class);
    $pendingCommand->run();

    $busFake->assertChained([
        $busFake->chainedBatch(static function (PendingBatch $pendingBatch) use ($highQueue): bool {
            return $pendingBatch->queue() === $highQueue;
        }),
        FinishRun::class,
    ]);
});

test('handle refuses a priority that does not exist', function (): void {
    $this->application()->instance(QueueingDispatcher::class, new BusFake($this->application()->make(QueueingDispatcher::class)));

    $pendingCommand = Assert::isInstanceOf($this->artisan(CheckMembershipsCommand::class, ['--priority' => fake()->word()]), PendingCommand::class);

    $pendingCommand->assertFailed();
});
