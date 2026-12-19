<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Drivers\GitHub;

use Carbon\CarbonImmutable;
use Generator;
use Maarheeze\Compass\Collections\CollectedIssueCollection;
use Maarheeze\Compass\Collections\CollectedPullRequestCollection;
use Maarheeze\Compass\Collections\CollectedRepositoryCollection;
use Maarheeze\Compass\Collections\CollectedSecurityAlertCollection;
use Maarheeze\Compass\Collections\CollectedWorkflowRunCollection;
use Maarheeze\Compass\Collector\CollectingFailed;
use Maarheeze\Compass\Collector\CollectorLogger;
use Maarheeze\Compass\Collector\Composer\ComposerFilesCollector;
use Maarheeze\Compass\Collector\Dependabot\DependabotFilesCollector;
use Maarheeze\Compass\Collector\DependabotSecurityUpdates\CollectedDependabotSecurityUpdates;
use Maarheeze\Compass\Collector\DependabotSecurityUpdates\DependabotSecurityUpdatesCollector;
use Maarheeze\Compass\Collector\Issues\IssuePriorityMapping;
use Maarheeze\Compass\Collector\Issues\IssuesCollector;
use Maarheeze\Compass\Collector\Issues\IssueTypeMapping;
use Maarheeze\Compass\Collector\Npm\NpmFilesCollector;
use Maarheeze\Compass\Collector\PullRequests\PullRequestsCollector;
use Maarheeze\Compass\Collector\Repositories\RepositoriesCollector;
use Maarheeze\Compass\Collector\RequestBudgetExhausted;
use Maarheeze\Compass\Collector\SecurityAlerts\SecurityAlertsCollector;
use Maarheeze\Compass\Collector\WorkflowRuns\WorkflowRunsCollector;

readonly class GitHubDriver implements
    ComposerFilesCollector,
    DependabotFilesCollector,
    DependabotSecurityUpdatesCollector,
    IssuesCollector,
    NpmFilesCollector,
    PullRequestsCollector,
    RepositoriesCollector,
    SecurityAlertsCollector,
    WorkflowRunsCollector
{
    public function __construct(
        private CollectorLogger $collectorLogger,
        private GitHubClient $gitHubClient,
        private string $organisation,
        private IssueTypeMapping $issueTypeMapping,
        private IssuePriorityMapping $issuePriorityMapping,
    ) {
    }

    /**
     * @throws CollectingFailed
     * @throws RequestBudgetExhausted
     */
    public function content(string $repositoryName, string $version): string
    {
        $blobQuery = new BlobQuery($this->gitHubClient, $this->organisation);

        try {
            return $blobQuery->text($repositoryName, $version);
        } catch (GitHubQueryFailed $gitHubQueryFailed) {
            throw CollectingFailed::fromThrowable($gitHubQueryFailed);
        }
    }

    /**
     * @throws CollectingFailed
     * @throws RequestBudgetExhausted
     */
    public function dependabotSecurityUpdates(string $repositoryName): CollectedDependabotSecurityUpdates
    {
        $dependabotSecurityUpdatesQuery = new DependabotSecurityUpdatesQuery(
            $this->collectorLogger,
            $this->gitHubClient,
            $this->organisation,
        );

        try {
            return $dependabotSecurityUpdatesQuery->dependabotSecurityUpdates($repositoryName);
        } catch (GitHubQueryFailed $gitHubQueryFailed) {
            throw CollectingFailed::fromThrowable($gitHubQueryFailed);
        }
    }

    /**
     * @throws CollectingFailed
     * @throws RequestBudgetExhausted
     */
    public function failedWorkflowRuns(string $repositoryName, CarbonImmutable $since): CollectedWorkflowRunCollection
    {
        $workflowRunsQuery = new WorkflowRunsQuery($this->gitHubClient, $this->organisation);

        try {
            return $workflowRunsQuery->failedWorkflowRuns($repositoryName, $since);
        } catch (GitHubQueryFailed $gitHubQueryFailed) {
            throw CollectingFailed::fromThrowable($gitHubQueryFailed);
        }
    }

    /**
     * @return Generator<int, CollectedIssueCollection>
     *
     * @throws CollectingFailed
     * @throws RequestBudgetExhausted
     */
    public function issues(): Generator
    {
        $issuesAndPullRequestsQuery = new IssuesAndPullRequestsQuery($this->collectorLogger, $this->gitHubClient, $this->organisation);

        try {
            yield from $issuesAndPullRequestsQuery->issues($this->issueTypeMapping, $this->issuePriorityMapping);
        } catch (GitHubQueryFailed $gitHubQueryFailed) {
            throw CollectingFailed::fromThrowable($gitHubQueryFailed);
        }
    }

    /**
     * @return Generator<int, CollectedPullRequestCollection>
     *
     * @throws CollectingFailed
     * @throws RequestBudgetExhausted
     */
    public function pullRequests(): Generator
    {
        $issuesAndPullRequestsQuery = new IssuesAndPullRequestsQuery($this->collectorLogger, $this->gitHubClient, $this->organisation);

        try {
            yield from $issuesAndPullRequestsQuery->pullRequests();
        } catch (GitHubQueryFailed $gitHubQueryFailed) {
            throw CollectingFailed::fromThrowable($gitHubQueryFailed);
        }
    }

    /**
     * @return Generator<int, CollectedRepositoryCollection>
     *
     * @throws CollectingFailed
     * @throws RequestBudgetExhausted
     */
    public function repositories(): Generator
    {
        $repositoriesQuery = new RepositoriesQuery($this->gitHubClient, $this->organisation);

        try {
            foreach ($repositoriesQuery->pages() as $repositoriesQueryResult) {
                yield $repositoriesQueryResult->collectedRepositories;
            }
        } catch (GitHubQueryFailed $gitHubQueryFailed) {
            throw CollectingFailed::fromThrowable($gitHubQueryFailed);
        }
    }

    /**
     * @return Generator<int, CollectedSecurityAlertCollection>
     *
     * @throws CollectingFailed
     * @throws RequestBudgetExhausted
     */
    public function securityAlerts(): Generator
    {
        $dependabotSecurityAlertsQuery = new DependabotSecurityAlertsQuery($this->gitHubClient, $this->organisation);

        try {
            yield from $dependabotSecurityAlertsQuery->securityAlerts();
        } catch (GitHubQueryFailed $gitHubQueryFailed) {
            throw CollectingFailed::fromThrowable($gitHubQueryFailed);
        }
    }
}
