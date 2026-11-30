<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector;

use Closure;
use Illuminate\Queue\Middleware\WithoutOverlapping;

readonly class JobLock
{
    public function __construct(
        private CollectorLogger $collectorLogger,
        private int $lockExpiryMinutes,
        private int $lockRetrySeconds,
    ) {
    }

    /**
     * @param Closure(LockedJob): mixed $next
     */
    public function handle(LockedJob $lockedJob, Closure $next): void
    {
        $lockedJobRan = false;

        new WithoutOverlapping($lockedJob->lockKey())
            ->releaseAfter($this->lockRetrySeconds)
            ->expireAfter($this->lockExpiryMinutes * 60)
            ->handle($lockedJob, static function (LockedJob $lockedJob) use ($next, &$lockedJobRan): void {
                $lockedJobRan = true;

                $next($lockedJob);
            });

        if ($lockedJobRan) {
            return;
        }

        $this->collectorLogger->debug('Job released, lock held', [
            'lock_key' => $lockedJob->lockKey(),
            'retry_seconds' => $this->lockRetrySeconds,
        ]);
    }
}
