<?php

declare(strict_types=1);

use Illuminate\Bus\PendingBatch;
use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Support\Testing\Fakes\BusFake;
use Maarheeze\Compass\Collector\Memberships\Jobs\CheckMemberships;
use Maarheeze\Compass\Collector\Runs\FinishRun;
use Maarheeze\Compass\Collector\TaskType;
use Maarheeze\Compass\Console\CheckMembershipsCommand;
use Maarheeze\Compass\Models\Run;

test('handle starts a run of the memberships task', function (): void {
    $this->app->instance(QueueingDispatcher::class, new BusFake($this->app->make(QueueingDispatcher::class)));

    $pendingCommand = $this->artisan(CheckMembershipsCommand::class);
    $pendingCommand->run();

    $this->assertDatabaseHas(Run::class, [
        'source' => null,
        'task' => TaskType::MEMBERSHIPS,
    ]);
});

test('handle runs the membership checks', function (): void {
    $busFake = new BusFake($this->app->make(QueueingDispatcher::class));
    $this->app->instance(QueueingDispatcher::class, $busFake);

    $pendingCommand = $this->artisan(CheckMembershipsCommand::class);
    $pendingCommand->run();

    $busFake->assertChained([
        $busFake->chainedBatch(static function (PendingBatch $pendingBatch): bool {
            return $pendingBatch->jobs->sole() instanceof CheckMemberships;
        }),
        FinishRun::class,
    ]);
});

test('handle puts the run on the queue of the priority', function (): void {
    $busFake = new BusFake($this->app->make(QueueingDispatcher::class));
    $this->app->instance(QueueingDispatcher::class, $busFake);
    $highQueue = fake()->slug();
    $this->setConfiguration('compass.high_queue', $highQueue);

    $pendingCommand = $this->artisan(CheckMembershipsCommand::class, ['--priority' => 'high']);
    $pendingCommand->run();

    $busFake->assertChained([
        $busFake->chainedBatch(static function (PendingBatch $pendingBatch) use ($highQueue): bool {
            return $pendingBatch->queue() === $highQueue;
        }),
        FinishRun::class,
    ]);
});

test('handle refuses a priority that does not exist', function (): void {
    $this->app->instance(QueueingDispatcher::class, new BusFake($this->app->make(QueueingDispatcher::class)));

    $pendingCommand = $this->artisan(CheckMembershipsCommand::class, ['--priority' => fake()->word()]);

    $pendingCommand->assertFailed();
});
