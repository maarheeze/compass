<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\PullRequests;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Collections\CollectedPullRequestCollection;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Models\PullRequest;
use Maarheeze\Compass\Models\PullRequestAssignee;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Uuid\Uuid;
use Psr\Clock\ClockInterface;

readonly class PullRequestSynchroniser
{
    public function __construct(
        private ClockInterface $clock,
        private CollectorLogger $collectorLogger,
    ) {
    }

    public function deleteUncollected(string $source, Uuid $runId): void
    {
        $uncollectedPullRequestQuery = PullRequest::query()
            ->ofSource($source)
            ->notReturnedByRun($runId);

        $this->collectorLogger->debug('Pull requests deleted', [
            'pull_requests' => $uncollectedPullRequestQuery->clone()
                ->pluck('external_reference')
                ->all(),
        ]);

        $uncollectedPullRequestQuery->delete();
    }

    public function storePullRequests(
        CollectedPullRequestCollection $collectedPullRequests,
        string $source,
        Uuid $runId,
    ): void {
        $repositoryIds = Repository::query()
            ->ofSource($source)
            ->ofFullNames($collectedPullRequests->repositoryLookupKeys())
            ->pluck('id', 'full_name');
        $collectedPullRequestQuery = PullRequest::query()
            ->ofSource($source)
            ->ofExternalIds($collectedPullRequests->externalIds());
        $storedPullRequestExternalReferences = $collectedPullRequestQuery->clone()->pluck('external_reference', 'id');
        $pullRequestValues = [];
        $collectedAt = CarbonImmutable::instance($this->clock->now());

        foreach ($collectedPullRequests as $collectedPullRequest) {
            $pullRequestValues[] = [
                'repository_id' => $repositoryIds->get($collectedPullRequest->repositoryLookupKey),
                'source' => $source,
                'external_id' => $collectedPullRequest->externalId,
                'repository_lookup_key' => $collectedPullRequest->repositoryLookupKey,
                'external_reference' => $collectedPullRequest->externalReference,
                'title' => $collectedPullRequest->title,
                'source_url' => $collectedPullRequest->sourceUrl,
                'author_login' => $collectedPullRequest->authorLogin,
                'is_draft' => $collectedPullRequest->isDraft,
                'opened_at' => $collectedPullRequest->openedAt,
                'run_id' => $runId,
                'collected_at' => $collectedAt,
            ];
        }

        PullRequest::query()->upsert($pullRequestValues, ['source', 'external_id']);

        $this->collectorLogger->debug('Pull requests stored', [
            'created' => $collectedPullRequestQuery
                ->whereKeyNot($storedPullRequestExternalReferences->keys())
                ->pluck('external_reference')
                ->all(),
            'updated' => $storedPullRequestExternalReferences->values()->all(),
        ]);

        $this->storeAssignees($collectedPullRequests, $source);
    }

    private function storeAssignees(CollectedPullRequestCollection $collectedPullRequests, string $source): void
    {
        $pullRequestsOfCollectedPullRequests = PullRequest::query()
            ->ofSource($source)
            ->ofExternalIds($collectedPullRequests->externalIds())
            ->get();
        $pullRequestIds = $pullRequestsOfCollectedPullRequests->pluck('id', 'external_id');
        $assigneeValues = [];
        $storedAt = CarbonImmutable::instance($this->clock->now());

        foreach ($collectedPullRequests as $collectedPullRequest) {
            foreach ($collectedPullRequest->assignees as $collectedAssignee) {
                $assigneeValues[] = [
                    'id' => Uuid::generate(),
                    'pull_request_id' => $pullRequestIds->get($collectedPullRequest->externalId),
                    'login' => $collectedAssignee->login,
                    'avatar_url' => $collectedAssignee->avatarUrl,
                    'created_at' => $storedAt,
                    'updated_at' => $storedAt,
                ];
            }
        }

        PullRequestAssignee::query()
            ->ofPullRequests($pullRequestsOfCollectedPullRequests)
            ->delete();
        PullRequestAssignee::query()->insert($assigneeValues);
    }
}
