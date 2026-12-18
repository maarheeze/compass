<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Queue;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Queue\Failed\DatabaseFailedJobProvider;
use Illuminate\Queue\Failed\DatabaseUuidFailedJobProvider;
use Illuminate\Queue\Failed\FailedJobProviderInterface;
use LogicException;
use Maarheeze\Compass\Collections\FailedJobCollection;
use Maarheeze\Compass\CompassNamespace;
use Maarheeze\Compass\Http\ItemsPerPage;
use Webmozart\Assert\Assert;

use function array_key_exists;
use function explode;
use function is_array;
use function is_int;
use function is_string;
use function json_decode;
use function sprintf;
use function str_replace;
use function trim;

readonly class FailedJobs
{
    public function __construct(
        private CompassNamespace $compassNamespace,
        private FailedJobProviderInterface $failedJobProvider,
        private Kernel $kernel,
    ) {
    }

    public function all(): FailedJobCollection
    {
        $failedJobs = new FailedJobCollection();

        foreach ($this->failedJobProvider->all() as $failedJobRecord) {
            $failedJob = $this->compassFailedJob($failedJobRecord);

            if ($failedJob === null) {
                continue;
            }

            $failedJobs->push($failedJob);
        }

        return $failedJobs;
    }

    public function count(): int
    {
        return match (true) {
            $this->failedJobProvider instanceof DatabaseFailedJobProvider,
            $this->failedJobProvider instanceof DatabaseUuidFailedJobProvider => $this->failedJobProvider
                ->getTable()
                ->where('payload', 'like', $this->compassPayloadPattern())
                ->count(),
            default => throw new LogicException('failed jobs not kept in the database'),
        };
    }

    public function delete(FailedJob $failedJob): void
    {
        $this->failedJobProvider->forget($failedJob->id);
    }

    public function find(string $id): ?FailedJob
    {
        $failedJobRecord = $this->failedJobProvider->find($id);

        if ($failedJobRecord === null) {
            return null;
        }

        return $this->compassFailedJob($failedJobRecord);
    }

    public function isCountable(): bool
    {
        return $this->failedJobProvider instanceof DatabaseFailedJobProvider
            || $this->failedJobProvider instanceof DatabaseUuidFailedJobProvider;
    }

    /**
     * @return LengthAwarePaginator<int, FailedJob>
     */
    public function listed(ItemsPerPage $itemsPerPage): LengthAwarePaginator
    {
        $failedJobs = $this->all();
        $currentPage = LengthAwarePaginator::resolveCurrentPage();

        $failedJobsPage = new LengthAwarePaginator(
            $failedJobs->forPage($currentPage, $itemsPerPage->value)->values(),
            $failedJobs->count(),
            $itemsPerPage->value,
            $currentPage,
            ['path' => LengthAwarePaginator::resolveCurrentPath()],
        );

        return $failedJobsPage->withQueryString();
    }

    public function retry(FailedJob $failedJob): void
    {
        $this->kernel->call('queue:retry', ['id' => [$failedJob->id]]);
    }

    private function compassFailedJob(object $failedJobRecord): ?FailedJob
    {
        $failedJobValues = (array) $failedJobRecord;
        $className = $this->className(Assert::string($failedJobValues['payload']));

        if ($className === null || !$this->compassNamespace->contains($className)) {
            return null;
        }

        $exceptionLines = explode("\n", Assert::string($failedJobValues['exception']), 2);

        return new FailedJob(
            $this->id($failedJobValues['id']),
            $className,
            $this->failedAt($failedJobValues['failed_at']),
            $exceptionLines[0],
            array_key_exists(1, $exceptionLines) ? trim($exceptionLines[1]) : '',
        );
    }

    private function compassPayloadPattern(): string
    {
        // JSON writes each backslash of a class name as two characters, which LIKE escapes differently per database.
        return sprintf('%%"displayName":"%s__%%', str_replace('\\', '__', $this->compassNamespace->name()));
    }

    private function className(string $payload): ?string
    {
        $payloadValues = json_decode($payload, true);

        if (
            !is_array($payloadValues)
            || !array_key_exists('displayName', $payloadValues)
            || !is_string($payloadValues['displayName'])
        ) {
            return null;
        }

        return $payloadValues['displayName'];
    }

    private function failedAt(mixed $failedAt): CarbonImmutable
    {
        if ($failedAt instanceof DateTimeInterface) {
            return CarbonImmutable::instance($failedAt);
        }

        return CarbonImmutable::parse(Assert::string($failedAt));
    }

    private function id(mixed $id): string
    {
        if (is_int($id)) {
            return (string) $id;
        }

        return Assert::string($id);
    }
}
