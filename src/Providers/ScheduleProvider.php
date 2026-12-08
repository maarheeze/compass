<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Providers;

use Illuminate\Config\Repository;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Maarheeze\Compass\Collector\CollectorType;
use Maarheeze\Compass\Collector\ScheduleFrequency;
use Maarheeze\Compass\Collector\SourceConfig;
use Maarheeze\Compass\Collector\SourceConfigs;
use Maarheeze\Compass\Console\CheckMembershipsCommand;
use Maarheeze\Compass\Console\CheckSiteEndpointsCommand;
use Maarheeze\Compass\Console\CollectCommand;
use Maarheeze\Compass\Console\InspectSitesCommand;
use Maarheeze\Compass\Console\PruneHistoryCommand;
use Maarheeze\Compass\View\RunTypeLabel;
use Webmozart\Assert\Assert;

class ScheduleProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule, Application $app): void {
            $runTypeLabel = $app->make(RunTypeLabel::class);

            foreach ($app->make(SourceConfigs::class)->all() as $sourceConfig) {
                $this->scheduleSource($schedule, $sourceConfig, $runTypeLabel);
            }

            $schedule
                ->command(CheckSiteEndpointsCommand::SIGNATURE)
                ->description($runTypeLabel->taskLabel(CheckSiteEndpointsCommand::TASK_TYPE))
                ->everyMinute();
            $schedule
                ->command(PruneHistoryCommand::SIGNATURE)
                ->description($runTypeLabel->taskLabel(PruneHistoryCommand::TASK_TYPE))
                ->daily();

            $this->scheduleAt(
                $schedule
                    ->command(InspectSitesCommand::SIGNATURE)
                    ->description($runTypeLabel->taskLabel(InspectSitesCommand::TASK_TYPE)),
                Assert::isInstanceOf(
                    $app->make(Repository::class)->get('compass.client.schedule'),
                    ScheduleFrequency::class,
                ),
            );

            $this->scheduleAt(
                $schedule
                    ->command(CheckMembershipsCommand::SIGNATURE)
                    ->description($runTypeLabel->taskLabel(CheckMembershipsCommand::TASK_TYPE)),
                Assert::isInstanceOf(
                    $app->make(Repository::class)->get('compass.authentication.membership_check.schedule'),
                    ScheduleFrequency::class,
                ),
            );
        });
    }

    private function scheduleAt(Event $event, ScheduleFrequency $scheduleFrequency): void
    {
        match ($scheduleFrequency) {
            ScheduleFrequency::EVERY_FIVE_MINUTES => $event->everyFiveMinutes(),
            ScheduleFrequency::EVERY_FIFTEEN_MINUTES => $event->everyFifteenMinutes(),
            ScheduleFrequency::EVERY_THIRTY_MINUTES => $event->everyThirtyMinutes(),
            ScheduleFrequency::HOURLY => $event->hourly(),
            ScheduleFrequency::DAILY => $event->daily(),
            ScheduleFrequency::WEEKLY => $event->weekly(),
        };
    }

    private function scheduleCollector(
        Schedule $schedule,
        string $source,
        string $collector,
        ScheduleFrequency $scheduleFrequency,
        RunTypeLabel $runTypeLabel,
    ): void {
        $event = $schedule->command(CollectCommand::SIGNATURE, [$source, $collector]);
        $collectorType = CollectorType::tryFrom($collector);

        if ($collectorType !== null) {
            $event->description($runTypeLabel->collectorLabel($source, $collectorType));
        }

        $this->scheduleAt($event, $scheduleFrequency);
    }

    private function scheduleSource(Schedule $schedule, SourceConfig $sourceConfig, RunTypeLabel $runTypeLabel): void
    {
        foreach ($sourceConfig->schedule() as $collector => $scheduleFrequency) {
            $this->scheduleCollector($schedule, $sourceConfig->key, $collector, $scheduleFrequency, $runTypeLabel);
        }
    }
}
