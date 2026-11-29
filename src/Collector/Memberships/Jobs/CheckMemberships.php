<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Memberships\Jobs;

use Illuminate\Bus\Batch;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Concerns\RetriesWhileLocked;
use Maarheeze\Compass\Collector\LockedJob;
use Maarheeze\Compass\Collector\TaskType;
use Maarheeze\Compass\Models\User;
use Webmozart\Assert\Assert;

class CheckMemberships implements LockedJob
{
    use Batchable;
    use InteractsWithQueue;
    use Queueable;
    use RetriesWhileLocked;

    public function handle(CollectorLogger $collectorLogger): void
    {
        $batch = Assert::isInstanceOf($this->batch(), Batch::class);
        $userChunks = User::query()
            ->lazyById()
            ->chunk(100);

        foreach ($userChunks as $users) {
            $checkMembershipJobs = [];

            foreach ($users as $user) {
                $checkMembershipJobs[] = new CheckMembership($user);

                $collectorLogger->debug('Membership check queued', ['user' => $user->nickname]);
            }

            $batch->add($checkMembershipJobs);
        }
    }

    public function lockKey(): string
    {
        return TaskType::MEMBERSHIPS->value;
    }
}
