<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Console;

use Illuminate\Console\Command;
use Maarheeze\Compass\Collector\QueuePriority;
use Maarheeze\Compass\Collector\RunRecorder;
use Maarheeze\Compass\Collector\SiteReports\Jobs\InspectSites;
use Maarheeze\Compass\Collector\TaskType;
use Maarheeze\Uuid\Uuid;
use Symfony\Component\Console\Input\InputOption;
use Webmozart\Assert\Assert;

class InspectSitesCommand extends Command
{
    public const string SIGNATURE = 'compass:sites-inspect';
    public const TaskType TASK_TYPE = TaskType::SITE_REPORTS;

    public function handle(RunRecorder $runRecorder): int
    {
        $queuePriority = $this->queuePriority();

        if ($queuePriority === null) {
            $this->error('The priority does not exist.');

            return self::FAILURE;
        }

        $runRecorder->startTask(Uuid::generate(), self::TASK_TYPE, new InspectSites(), $queuePriority);

        return self::SUCCESS;
    }

    protected function configure(): void
    {
        $this
            ->setName(self::SIGNATURE)
            ->setDescription('Ask the client on each site for its report')
            ->addOption(
                'priority',
                null,
                InputOption::VALUE_REQUIRED,
                'The queue priority of the run: high, medium or low; without it, medium',
            );
    }

    private function queuePriority(): ?QueuePriority
    {
        $priority = $this->option('priority');

        if ($priority === null) {
            return QueuePriority::MEDIUM;
        }

        return QueuePriority::tryFrom(Assert::string($priority));
    }
}
