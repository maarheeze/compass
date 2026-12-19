<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Issues;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Collections\CollectedIssueCollection;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Models\Issue;
use Maarheeze\Compass\Models\IssueAssignee;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Uuid\Uuid;
use Psr\Clock\ClockInterface;

readonly class IssueSynchroniser
{
    public function __construct(
        private ClockInterface $clock,
        private CollectorLogger $collectorLogger,
    ) {
    }

    public function deleteUncollected(string $source, Uuid $runId): void
    {
        $uncollectedIssueQuery = Issue::query()
            ->ofSource($source)
            ->notReturnedByRun($runId);

        $this->collectorLogger->debug('Issues deleted', [
            'issues' => $uncollectedIssueQuery->clone()
                ->pluck('external_reference')
                ->all(),
        ]);

        $uncollectedIssueQuery->delete();
    }

    public function storeIssues(
        CollectedIssueCollection $collectedIssues,
        string $source,
        Uuid $runId,
    ): void {
        $repositoryIds = Repository::query()
            ->ofSource($source)
            ->ofFullNames($collectedIssues->repositoryLookupKeys())
            ->pluck('id', 'full_name');
        $collectedIssueQuery = Issue::query()
            ->ofSource($source)
            ->ofExternalIds($collectedIssues->externalIds());
        $storedIssueExternalReferences = $collectedIssueQuery->clone()->pluck('external_reference', 'id');
        $issueValues = [];
        $collectedAt = CarbonImmutable::instance($this->clock->now());

        foreach ($collectedIssues as $collectedIssue) {
            $issueValues[] = [
                'repository_id' => $repositoryIds->get($collectedIssue->repositoryLookupKey),
                'source' => $source,
                'external_id' => $collectedIssue->externalId,
                'repository_lookup_key' => $collectedIssue->repositoryLookupKey,
                'external_reference' => $collectedIssue->externalReference,
                'title' => $collectedIssue->title,
                'type' => $collectedIssue->type,
                'priority' => $collectedIssue->priority,
                'source_url' => $collectedIssue->sourceUrl,
                'author_login' => $collectedIssue->authorLogin,
                'opened_at' => $collectedIssue->openedAt,
                'run_id' => $runId,
                'collected_at' => $collectedAt,
            ];
        }

        Issue::query()->upsert($issueValues, ['source', 'external_id']);

        $this->collectorLogger->debug('Issues stored', [
            'created' => $collectedIssueQuery
                ->whereKeyNot($storedIssueExternalReferences->keys())
                ->pluck('external_reference')
                ->all(),
            'updated' => $storedIssueExternalReferences->values()->all(),
        ]);

        $this->storeAssignees($collectedIssues, $source);
    }

    private function storeAssignees(CollectedIssueCollection $collectedIssues, string $source): void
    {
        $issuesOfCollectedIssues = Issue::query()
            ->ofSource($source)
            ->ofExternalIds($collectedIssues->externalIds())
            ->get();
        $issueIds = $issuesOfCollectedIssues->pluck('id', 'external_id');
        $assigneeValues = [];
        $storedAt = CarbonImmutable::instance($this->clock->now());

        foreach ($collectedIssues as $collectedIssue) {
            foreach ($collectedIssue->assignees as $collectedAssignee) {
                $assigneeValues[] = [
                    'id' => Uuid::generate(),
                    'issue_id' => $issueIds->get($collectedIssue->externalId),
                    'login' => $collectedAssignee->login,
                    'avatar_url' => $collectedAssignee->avatarUrl,
                    'created_at' => $storedAt,
                    'updated_at' => $storedAt,
                ];
            }
        }

        IssueAssignee::query()
            ->ofIssues($issuesOfCollectedIssues)
            ->delete();
        IssueAssignee::query()->insert($assigneeValues);
    }
}
