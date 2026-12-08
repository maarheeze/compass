<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Console;

use Illuminate\Console\Command;
use Maarheeze\Compass\Collector\History\Jobs\PruneHistory;
use Maarheeze\Compass\Collector\QueuePriority;
use Maarheeze\Compass\Collector\RunRecorder;
use Maarheeze\Compass\Collector\TaskType;
use Maarheeze\Uuid\Uuid;
use Symfony\Component\Console\Input\InputOption;
use Webmozart\Assert\Assert;

class PruneHistoryCommand extends Command
{
    public const string SIGNATURE = 'compass:history-prune';
    public const TaskType TASK_TYPE = TaskType::HISTORY;

    public function handle(RunRecorder $runRecorder): int
    {
        $queuePriority = $this->queuePriority();

        if ($queuePriority === null) {
            $this->error('The priority does not exist.');

            return self::FAILURE;
        }

        $runRecorder->startTask(Uuid::generate(), self::TASK_TYPE, new PruneHistory(), $queuePriority);

        return self::SUCCESS;
    }

    protected function configure(): void
    {
        $this
            ->setName(self::SIGNATURE)
            ->setDescription('Remove the endpoint checks, the runs and the alerts marked done older than the history days')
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
