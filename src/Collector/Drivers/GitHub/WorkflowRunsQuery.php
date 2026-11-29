<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Drivers\GitHub;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Collections\CollectedWorkflowRunCollection;
use Maarheeze\Compass\Collector\RequestBudgetExhausted;
use Maarheeze\Compass\Collector\WorkflowRuns\CollectedWorkflowRun;
use Maarheeze\Compass\Collector\WorkflowRuns\WorkflowRunOutcome;
use Webmozart\Assert\Assert;

use function count;
use function http_build_query;
use function sprintf;

readonly class WorkflowRunsQuery
{
    private const int RUNS_PER_PAGE = 100;

    public function __construct(
        private GitHubClient $gitHubClient,
        private string $organisation,
    ) {
    }

    /**
     * @throws GitHubQueryFailed
     * @throws RequestBudgetExhausted
     */
    public function failedWorkflowRuns(string $repositoryName, CarbonImmutable $since): CollectedWorkflowRunCollection
    {
        $failedWorkflowRuns = new CollectedWorkflowRunCollection();

        foreach (WorkflowRunOutcome::cases() as $outcome) {
            $failedWorkflowRuns = $failedWorkflowRuns->merge(
                $this->workflowRunsWithOutcome($repositoryName, $since, $outcome),
            );
        }

        return $failedWorkflowRuns;
    }

    /**
     * @param array<array-key, mixed> $workflowRun
     */
    private function collectedWorkflowRun(array $workflowRun, WorkflowRunOutcome $outcome): CollectedWorkflowRun
    {
        return new CollectedWorkflowRun(
            Assert::string($workflowRun['path']),
            $outcome,
            CarbonImmutable::parse(Assert::string($workflowRun['created_at'])),
            Assert::string($workflowRun['html_url']),
        );
    }

    /**
     * @throws GitHubQueryFailed
     * @throws RequestBudgetExhausted
     */
    private function workflowRunsWithOutcome(
        string $repositoryName,
        CarbonImmutable $since,
        WorkflowRunOutcome $outcome,
    ): CollectedWorkflowRunCollection {
        $workflowRunsWithOutcome = new CollectedWorkflowRunCollection();
        $page = 1;

        do {
            $queryString = http_build_query([
                'status' => $outcome->value,
                'created' => sprintf('>=%s', $since->toIso8601ZuluString()),
                'per_page' => self::RUNS_PER_PAGE,
                'page' => $page,
            ]);
            $response = $this->gitHubClient->get(sprintf(
                'repos/%s/%s/actions/runs?%s',
                $this->organisation,
                $repositoryName,
                $queryString,
            ));
            $workflowRunsOfPage = Assert::isList($response->json('workflow_runs'));

            foreach ($workflowRunsOfPage as $workflowRun) {
                $workflowRunsWithOutcome->push($this->collectedWorkflowRun(Assert::isArray($workflowRun), $outcome));
            }

            $page++;
        } while (count($workflowRunsOfPage) === self::RUNS_PER_PAGE);

        return $workflowRunsWithOutcome;
    }
}
