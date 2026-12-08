<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Console;

use Illuminate\Console\Command;
use Maarheeze\Compass\Collector\Memberships\Jobs\CheckMemberships;
use Maarheeze\Compass\Collector\QueuePriority;
use Maarheeze\Compass\Collector\RunRecorder;
use Maarheeze\Compass\Collector\TaskType;
use Maarheeze\Uuid\Uuid;
use Symfony\Component\Console\Input\InputOption;
use Webmozart\Assert\Assert;

class CheckMembershipsCommand extends Command
{
    public const string SIGNATURE = 'compass:memberships-check';
    public const TaskType TASK_TYPE = TaskType::MEMBERSHIPS;

    public function handle(RunRecorder $runRecorder): int
    {
        $queuePriority = $this->queuePriority();

        if ($queuePriority === null) {
            $this->error('The priority does not exist.');

            return self::FAILURE;
        }

        $runRecorder->startTask(Uuid::generate(), self::TASK_TYPE, new CheckMemberships(), $queuePriority);

        return self::SUCCESS;
    }

    protected function configure(): void
    {
        $this
            ->setName(self::SIGNATURE)
            ->setDescription('Sign out the users who are no longer active members of the organisation')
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
