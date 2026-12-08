<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Scheduling;

use Carbon\CarbonImmutable;
use Illuminate\Console\Application;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Maarheeze\Compass\Collections\ScheduledCommandCollection;
use Maarheeze\Compass\Collector\QueuePriority;
use Maarheeze\Compass\Console\CheckSiteEndpointsCommand;
use Psr\Clock\ClockInterface;

use function sprintf;
use function str_starts_with;
use function strlen;
use function substr;

readonly class ScheduledCommands
{
    private const string COMMAND_PREFIX = 'compass:';

    public function __construct(
        private ClockInterface $clock,
        private Kernel $kernel,
        private Schedule $schedule,
    ) {
    }

    public function all(): ScheduledCommandCollection
    {
        $scheduledCommands = new ScheduledCommandCollection();

        foreach ($this->schedule->events() as $event) {
            $scheduledCommand = $this->scheduledCommand($event);

            if ($scheduledCommand === null) {
                continue;
            }

            $scheduledCommands->push($scheduledCommand);
        }

        return $scheduledCommands;
    }

    public function run(string $mutexName): void
    {
        $command = sprintf('%s --priority=%s', $this->all()->withMutexName($mutexName)->command, QueuePriority::HIGH->value);

        $this->kernel->call($command);
    }

    private function command(Event $event): ?string
    {
        $artisanPrefix = sprintf('%s %s ', Application::phpBinary(), Application::artisanBinary());

        if ($event->command === null || !str_starts_with($event->command, $artisanPrefix)) {
            return null;
        }

        $command = substr($event->command, strlen($artisanPrefix));

        if (!str_starts_with($command, self::COMMAND_PREFIX)) {
            return null;
        }

        return $command;
    }

    private function label(Event $event, string $command): string
    {
        if ($event->description === null) {
            return $command;
        }

        return $event->description;
    }

    private function scheduledCommand(Event $event): ?ScheduledCommand
    {
        $command = $this->command($event);

        if ($command === null || $command === CheckSiteEndpointsCommand::SIGNATURE) {
            return null;
        }

        return new ScheduledCommand(
            $command,
            $this->label($event, $command),
            $event->mutexName(),
            CarbonImmutable::instance($event->nextRunDate($this->clock->now())),
        );
    }
}
