<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector;

use Closure;
use Illuminate\Log\Context\Repository as Context;
use Maarheeze\Compass\Models\RunResult;
use Maarheeze\Uuid\Uuid;
use Webmozart\Assert\Assert;

readonly class RecordRunResult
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
        if (!$lockedJob instanceof SubjectJob) {
            $next($lockedJob);

            return;
        }

        try {
            $next($lockedJob);
        } catch (CollectingFailed $collectingFailed) {
            $messages = $this->exceptionMessages->messages($collectingFailed);

            $this->storeRunResult($lockedJob, RunResultStatus::FAILED, $messages);

            $this->collectorLogger->debug('Collecting failed', ['messages' => $messages]);

            return;
        }

        if ($lockedJob->skipsSubject()) {
            return;
        }

        $this->storeRunResult($lockedJob, RunResultStatus::SUCCEEDED, []);
    }

    /**
     * @param list<string> $messages
     */
    private function storeRunResult(SubjectJob $subjectJob, RunResultStatus $runResultStatus, array $messages): void
    {
        $runResult = new RunResult([
            'run_id' => Uuid::fromString(Assert::string($this->context->get(RunRecorder::RUN_ID_CONTEXT_KEY))),
            'status' => $runResultStatus,
            'messages' => $messages,
        ]);
        $runResult->subject()->associate($subjectJob->subject());
        $runResult->save();
    }
}
