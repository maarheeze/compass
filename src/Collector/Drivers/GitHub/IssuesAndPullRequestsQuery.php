<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Drivers\GitHub;

use Carbon\CarbonImmutable;
use Generator;
use Maarheeze\Compass\Collections\CollectedAssigneeCollection;
use Maarheeze\Compass\Collections\CollectedIssueCollection;
use Maarheeze\Compass\Collections\CollectedPullRequestCollection;
use Maarheeze\Compass\Collector\CollectedAssignee;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Issues\CollectedIssue;
use Maarheeze\Compass\Collector\Issues\IssuePriority;
use Maarheeze\Compass\Collector\Issues\IssuePriorityMapping;
use Maarheeze\Compass\Collector\Issues\IssueTypeMapping;
use Maarheeze\Compass\Collector\PullRequests\CollectedPullRequest;
use Maarheeze\Compass\Collector\RequestBudgetExhausted;
use Webmozart\Assert\Assert;

use function array_key_last;
use function array_slice;
use function count;
use function explode;
use function http_build_query;
use function implode;
use function in_array;
use function sprintf;

readonly class IssuesAndPullRequestsQuery
{
    private const int PAGE_SIZE = 100;

    public function __construct(
        private CollectorLogger $collectorLogger,
        private GitHubClient $gitHubClient,
        private string $organisation,
    ) {
    }

    /**
     * @return Generator<int, CollectedIssueCollection>
     *
     * @throws GitHubQueryFailed
     * @throws RequestBudgetExhausted
     */
    public function issues(IssueTypeMapping $issueTypeMapping, IssuePriorityMapping $issuePriorityMapping): Generator
    {
        foreach ($this->searchPages('is:issue') as $itemResponses) {
            $collectedIssues = new CollectedIssueCollection();

            foreach ($itemResponses as $itemResponse) {
                $collectedIssues->push($this->getCollectedIssue($itemResponse, $issueTypeMapping, $issuePriorityMapping));
            }

            yield $collectedIssues;
        }
    }

    /**
     * @return Generator<int, CollectedPullRequestCollection>
     *
     * @throws GitHubQueryFailed
     * @throws RequestBudgetExhausted
     */
    public function pullRequests(): Generator
    {
        foreach ($this->searchPages('is:pr') as $itemResponses) {
            $collectedPullRequests = new CollectedPullRequestCollection();

            foreach ($itemResponses as $itemResponse) {
                $collectedPullRequests->push($this->getCollectedPullRequest($itemResponse));
            }

            yield $collectedPullRequests;
        }
    }

    /**
     * @param array<mixed> $itemResponse
     */
    private function getAssignees(array $itemResponse): CollectedAssigneeCollection
    {
        $collectedAssignees = new CollectedAssigneeCollection();

        foreach (Assert::isList($itemResponse['assignees']) as $assigneeResponse) {
            $assigneeAttributes = Assert::isArray($assigneeResponse);

            $collectedAssignees->push(new CollectedAssignee(
                Assert::string($assigneeAttributes['login']),
                Assert::string($assigneeAttributes['avatar_url']),
            ));
        }

        return $collectedAssignees;
    }

    private function getAuthorLogin(mixed $userResponse): ?string
    {
        if ($userResponse === null) {
            return null;
        }

        return Assert::string(Assert::isArray($userResponse)['login']);
    }

    /**
     * @param array<mixed> $itemResponse
     */
    private function getCollectedIssue(
        array $itemResponse,
        IssueTypeMapping $issueTypeMapping,
        IssuePriorityMapping $issuePriorityMapping,
    ): CollectedIssue {
        return new CollectedIssue(
            Assert::string($itemResponse['node_id']),
            $this->getRepositoryFullName($itemResponse),
            $this->getExternalReference($itemResponse),
            Assert::string($itemResponse['title']),
            $issueTypeMapping->issueType($this->getIssueTypeName($itemResponse['type'])),
            $this->getIssuePriority($itemResponse, $issuePriorityMapping),
            Assert::string($itemResponse['html_url']),
            $this->getAuthorLogin($itemResponse['user']),
            CarbonImmutable::parse(Assert::string($itemResponse['created_at'])),
            $this->getAssignees($itemResponse),
        );
    }

    /**
     * @param array<mixed> $itemResponse
     */
    private function getCollectedPullRequest(array $itemResponse): CollectedPullRequest
    {
        return new CollectedPullRequest(
            Assert::string($itemResponse['node_id']),
            $this->getRepositoryFullName($itemResponse),
            $this->getExternalReference($itemResponse),
            Assert::string($itemResponse['title']),
            Assert::string($itemResponse['html_url']),
            $this->getAuthorLogin($itemResponse['user']),
            Assert::boolean($itemResponse['draft']),
            CarbonImmutable::parse(Assert::string($itemResponse['created_at'])),
            $this->getAssignees($itemResponse),
        );
    }

    /**
     * @param array<mixed> $itemResponse
     */
    private function getExternalReference(array $itemResponse): string
    {
        return sprintf(
            '%s#%d',
            $this->getRepositoryFullName($itemResponse),
            Assert::integer($itemResponse['number']),
        );
    }

    /**
     * @param array<mixed> $itemResponse
     */
    private function getIssuePriority(array $itemResponse, IssuePriorityMapping $issuePriorityMapping): ?IssuePriority
    {
        $this->collectorLogger->debug('Issue field values read', [
            'issue' => $this->getExternalReference($itemResponse),
            'issue_field_values' => $itemResponse['issue_field_values'],
        ]);

        foreach (Assert::isList($itemResponse['issue_field_values']) as $issueFieldValueResponse) {
            $issuePriority = $this->getIssuePriorityOfFieldValue(
                Assert::isArray($issueFieldValueResponse),
                $issuePriorityMapping,
            );

            if ($issuePriority !== null) {
                return $issuePriority;
            }
        }

        return null;
    }

    /**
     * @param array<mixed> $issueFieldValueAttributes
     */
    private function getIssuePriorityOfFieldValue(
        array $issueFieldValueAttributes,
        IssuePriorityMapping $issuePriorityMapping,
    ): ?IssuePriority {
        if ($issueFieldValueAttributes['data_type'] !== 'single_select') {
            return null;
        }

        return $issuePriorityMapping->issuePriority(
            Assert::string($issueFieldValueAttributes['issue_field_name']),
            Assert::string(Assert::isArray($issueFieldValueAttributes['single_select_option'])['name']),
        );
    }

    private function getIssueTypeName(mixed $typeResponse): ?string
    {
        if ($typeResponse === null) {
            return null;
        }

        return Assert::string(Assert::isArray($typeResponse)['name']);
    }

    /**
     * @param list<array<mixed>> $itemResponses
     *
     * @return list<string>
     */
    private function getItemIdsCreatedAt(array $itemResponses, string $createdAt): array
    {
        $itemIds = [];

        foreach ($itemResponses as $itemResponse) {
            if ($itemResponse['created_at'] !== $createdAt) {
                continue;
            }

            $itemIds[] = Assert::string($itemResponse['node_id']);
        }

        return $itemIds;
    }

    /**
     * @return list<array<mixed>>
     *
     * @throws GitHubQueryFailed
     * @throws RequestBudgetExhausted
     */
    private function getItemResponses(string $typeQualifier, ?string $createdFrom): array
    {
        $response = $this->gitHubClient->get($this->getSearchUrl($typeQualifier, $createdFrom));
        $searchResponse = Assert::isArray($response->json());

        if (Assert::boolean($searchResponse['incomplete_results'])) {
            throw new GitHubQueryFailed(new GitHubSearchIncomplete());
        }

        $itemResponses = [];

        foreach (Assert::isList($searchResponse['items']) as $itemResponse) {
            $itemResponses[] = Assert::isArray($itemResponse);
        }

        return $itemResponses;
    }

    /**
     * @param array<mixed> $itemResponse
     */
    private function getRepositoryFullName(array $itemResponse): string
    {
        $repositoryUrlSegments = explode('/', Assert::string($itemResponse['repository_url']));

        return implode('/', array_slice($repositoryUrlSegments, -2));
    }

    private function getSearchUrl(string $typeQualifier, ?string $createdFrom): string
    {
        $qualifiers = [sprintf('org:%s', $this->organisation), $typeQualifier, 'is:open', 'archived:false'];

        if ($createdFrom !== null) {
            $qualifiers[] = sprintf('created:>=%s', $createdFrom);
        }

        return sprintf('search/issues?%s', http_build_query([
            'q' => implode(' ', $qualifiers),
            'sort' => 'created',
            'order' => 'asc',
            'per_page' => self::PAGE_SIZE,
        ]));
    }

    /**
     * @param list<array<mixed>> $itemResponses
     * @param list<string> $seenItemIds
     *
     * @return list<array<mixed>>
     */
    private function getUnseenItemResponses(array $itemResponses, array $seenItemIds): array
    {
        $unseenItemResponses = [];

        foreach ($itemResponses as $itemResponse) {
            if (in_array($itemResponse['node_id'], $seenItemIds, true)) {
                continue;
            }

            $unseenItemResponses[] = $itemResponse;
        }

        return $unseenItemResponses;
    }

    /**
     * @return Generator<int, list<array<mixed>>>
     *
     * @throws GitHubQueryFailed
     * @throws RequestBudgetExhausted
     */
    private function searchPages(string $typeQualifier): Generator
    {
        $createdFrom = null;
        $itemIdsSeenAtCreatedFrom = [];

        do {
            $itemResponses = $this->getItemResponses($typeQualifier, $createdFrom);

            yield $this->getUnseenItemResponses($itemResponses, $itemIdsSeenAtCreatedFrom);

            if (count($itemResponses) < self::PAGE_SIZE) {
                return;
            }

            $lastCreatedAt = Assert::string($itemResponses[array_key_last($itemResponses)]['created_at']);
            $itemIdsCreatedAtLast = $this->getItemIdsCreatedAt($itemResponses, $lastCreatedAt);
            $itemIdsSeenAtCreatedFrom = $lastCreatedAt === $createdFrom
                ? [...$itemIdsSeenAtCreatedFrom, ...$itemIdsCreatedAtLast]
                : $itemIdsCreatedAtLast;
            $createdFrom = $lastCreatedAt;
        } while (true);
    }
}
