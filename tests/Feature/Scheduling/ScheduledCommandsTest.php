<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Console\ClosureCommand;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Maarheeze\Compass\Collector\QueuePriority;
use Maarheeze\Compass\Console\CheckSiteEndpointsCommand;
use Maarheeze\Compass\Scheduling\ScheduledCommands;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;
use Webmozart\Assert\Assert;

test('all lists a scheduled command of compass without the php binary and artisan', function (): void {
    $command = sprintf('compass:%s', fake()->slug());
    $schedule = new Schedule();
    $schedule->command($command);
    $this->application()->instance(Schedule::class, $schedule);

    $scheduledCommands = $this->application()->make(ScheduledCommands::class);
    $allScheduledCommands = $scheduledCommands->all();

    expect($allScheduledCommands->sole()->command)
        ->toBe($command);
});

test('all leaves out the endpoints check, which runs every minute only to find the endpoints that are due', function (): void {
    $schedule = new Schedule();
    $schedule->command(CheckSiteEndpointsCommand::SIGNATURE);
    $this->application()->instance(Schedule::class, $schedule);

    $scheduledCommands = $this->application()->make(ScheduledCommands::class);
    $allScheduledCommands = $scheduledCommands->all();

    expect($allScheduledCommands)
        ->toBeEmpty();
});

test('all leaves out a scheduled command that is not of compass', function (): void {
    $schedule = new Schedule();
    $schedule->command(fake()->slug());
    $this->application()->instance(Schedule::class, $schedule);

    $scheduledCommands = $this->application()->make(ScheduledCommands::class);
    $allScheduledCommands = $scheduledCommands->all();

    expect($allScheduledCommands)
        ->toBeEmpty();
});

test('all leaves out a scheduled event that is not an artisan command', function (): void {
    $schedule = new Schedule();
    $schedule->exec(sprintf('compass:%s', fake()->slug()));
    $this->application()->instance(Schedule::class, $schedule);

    $scheduledCommands = $this->application()->make(ScheduledCommands::class);
    $allScheduledCommands = $scheduledCommands->all();

    expect($allScheduledCommands)
        ->toBeEmpty();
});

test('all labels a scheduled command with the description of its event', function (): void {
    $description = fake()->sentence();
    $schedule = new Schedule();
    $schedule
        ->command(sprintf('compass:%s', fake()->slug()))
        ->description($description);
    $this->application()->instance(Schedule::class, $schedule);

    $scheduledCommands = $this->application()->make(ScheduledCommands::class);
    $allScheduledCommands = $scheduledCommands->all();

    expect($allScheduledCommands->sole()->label)
        ->toBe($description);
});

test('all labels a scheduled command without a description with its command', function (): void {
    $command = sprintf('compass:%s', fake()->slug());
    $schedule = new Schedule();
    $schedule->command($command);
    $this->application()->instance(Schedule::class, $schedule);

    $scheduledCommands = $this->application()->make(ScheduledCommands::class);
    $allScheduledCommands = $scheduledCommands->all();

    expect($allScheduledCommands->sole()->label)
        ->toBe($command);
});

test('all names a scheduled command by the mutex name of its event', function (): void {
    $schedule = new Schedule();
    $event = $schedule->command(sprintf('compass:%s', fake()->slug()));
    $this->application()->instance(Schedule::class, $schedule);

    $scheduledCommands = $this->application()->make(ScheduledCommands::class);
    $allScheduledCommands = $scheduledCommands->all();

    expect($allScheduledCommands->sole()->mutexName)
        ->toBe($event->mutexName());
});

test('all gives the next run of a scheduled command after the current time', function (): void {
    $now = CarbonImmutable::instance(fake()->dateTime());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $schedule = new Schedule();
    $schedule
        ->command(sprintf('compass:%s', fake()->slug()))
        ->daily();
    $this->application()->instance(Schedule::class, $schedule);

    $scheduledCommands = $this->application()->make(ScheduledCommands::class);
    $allScheduledCommands = $scheduledCommands->all();

    expect($allScheduledCommands->sole()->nextRunAt->getTimestamp())
        ->toBe($now->addDay()
            ->startOfDay()
            ->getTimestamp());
});

test('run runs the scheduled command of the mutex name with its arguments', function (): void {
    $recordedArguments = [];
    $kernel = Assert::isInstanceOf($this->application()->make(Kernel::class), ConsoleKernel::class);
    $kernel->registerCommand(new ClosureCommand(
        'compass:fake-command {argument} {--priority=}',
        function (string $argument) use (&$recordedArguments): void {
            $recordedArguments[] = $argument;
        },
    ));
    $argument = fake()->unique()->words(2, true);
    $schedule = new Schedule();
    $event = $schedule->command('compass:fake-command', [$argument]);
    $schedule->command('compass:fake-command', [fake()->unique()->words(2, true)]);
    $this->application()->instance(Schedule::class, $schedule);

    $scheduledCommands = $this->application()->make(ScheduledCommands::class);
    $scheduledCommands->run($event->mutexName());

    expect($recordedArguments)
        ->toBe([$argument]);
});

test('run runs the scheduled command on the high priority', function (): void {
    $recordedPriorities = [];
    $kernel = Assert::isInstanceOf($this->application()->make(Kernel::class), ConsoleKernel::class);
    $kernel->registerCommand(new ClosureCommand(
        'compass:fake-command {--priority=}',
        function (string $priority) use (&$recordedPriorities): void {
            $recordedPriorities[] = $priority;
        },
    ));
    $schedule = new Schedule();
    $event = $schedule->command('compass:fake-command');
    $this->application()->instance(Schedule::class, $schedule);

    $scheduledCommands = $this->application()->make(ScheduledCommands::class);
    $scheduledCommands->run($event->mutexName());

    expect($recordedPriorities)
        ->toBe([QueuePriority::HIGH->value]);
});
