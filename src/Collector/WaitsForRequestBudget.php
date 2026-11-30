<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector;

use Closure;

readonly class WaitsForRequestBudget
{
    public function __construct(
        private CollectorLogger $collectorLogger,
    ) {
    }

    /**
     * @param Closure(LockedJob): mixed $next
     */
    public function handle(LockedJob $lockedJob, Closure $next): void
    {
        try {
            $next($lockedJob);
        } catch (RequestBudgetExhausted $requestBudgetExhausted) {
            $lockedJob->releaseAfter($requestBudgetExhausted->secondsUntilRoom);

            $this->collectorLogger->debug('Job released, request budget exhausted', [
                'seconds_until_room' => $requestBudgetExhausted->secondsUntilRoom,
            ]);
        }
    }
}
