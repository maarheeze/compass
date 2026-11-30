<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector;

use Closure;
use Illuminate\Log\Context\Repository as Context;
use Maarheeze\Compass\Models\RunFailure;
use Maarheeze\Uuid\Uuid;
use Webmozart\Assert\Assert;

use function array_values;

readonly class RecordRunFailure
{
    public function __construct(
        private CollectorLogger $collectorLogger,
        private Context $context,
        private ExceptionMessages $exceptionMessages,
    ) {
    }

    /**
     * @param Closure(LockedJob): mixed $next
     */
    public function handle(LockedJob $lockedJob, Closure $next): void
    {
        if ($lockedJob instanceof SubjectJob) {
            $next($lockedJob);

            return;
        }

        try {
            $next($lockedJob);
        } catch (CollectingFailed $collectingFailed) {
            $messages = $this->exceptionMessages->messages($collectingFailed);

            RunFailure::query()->create([
                'run_id' => Uuid::fromString(Assert::string($this->context->get(RunRecorder::RUN_ID_CONTEXT_KEY))),
                'context' => array_values($this->context->except([RunRecorder::RUN_ID_CONTEXT_KEY])),
                'messages' => $messages,
            ]);

            $this->collectorLogger->debug('Collecting failed', ['messages' => $messages]);
        }
    }
}
