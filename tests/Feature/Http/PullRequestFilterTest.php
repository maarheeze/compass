<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Maarheeze\Compass\Http\Assignee;
use Maarheeze\Compass\Http\AssigneeFilter;
use Maarheeze\Compass\Http\LinkedRepositoryFilter;
use Maarheeze\Compass\Http\PullRequestFilter;
use Maarheeze\Compass\Models\PullRequest;
use Maarheeze\Compass\Models\PullRequestAssignee;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\View\FilterOption;

test('pull requests without a filter are all the pull requests', function (): void {
    $pullRequests = PullRequest::factory()
        ->count(2)
        ->create();
    $pullRequestFilter = new PullRequestFilter(AssigneeFilter::everyone(), LinkedRepositoryFilter::everyRepository());

    $filteredPullRequests = $pullRequestFilter->pullRequests(PullRequest::query())->get();

    expect($filteredPullRequests->modelKeys())
        ->toEqualCanonicalizing($pullRequests->modelKeys());
});

test('pull requests on an assignee and a repository are the pull requests of both', function (): void {
    $repository = Repository::factory()->create();
    $matchingPullRequest = PullRequest::factory()->create(['repository_id' => $repository->id]);
    $pullRequestAssignee = PullRequestAssignee::factory()->create(['pull_request_id' => $matchingPullRequest->id]);
    $otherRepositoryPullRequest = PullRequest::factory()->create([
        'source' => $matchingPullRequest->source,
        'repository_id' => Repository::factory(),
    ]);
    PullRequestAssignee::factory()->create([
        'pull_request_id' => $otherRepositoryPullRequest->id,
        'login' => $pullRequestAssignee->login,
    ]);
    PullRequest::factory()->create(['repository_id' => $repository->id]);
    $pullRequestFilter = new PullRequestFilter(
        AssigneeFilter::onAssignee(new Assignee($matchingPullRequest->source, $pullRequestAssignee->login)),
        LinkedRepositoryFilter::ofRepository($repository),
    );

    $filteredPullRequests = $pullRequestFilter->pullRequests(PullRequest::query())->get();

    expect($filteredPullRequests->sole()->is($matchingPullRequest))
        ->toBeTrue();
});

test('assignees filter counts only the pull requests of the chosen repository', function (): void {
    $repository = Repository::factory()->create();
    $pullRequest = PullRequest::factory()->create(['repository_id' => $repository->id]);
    $pullRequestAssignee = PullRequestAssignee::factory()->create(['pull_request_id' => $pullRequest->id]);
    $otherRepositoryPullRequest = PullRequest::factory()->create([
        'source' => $pullRequest->source,
        'repository_id' => Repository::factory(),
    ]);
    PullRequestAssignee::factory()->create([
        'pull_request_id' => $otherRepositoryPullRequest->id,
        'login' => $pullRequestAssignee->login,
    ]);
    $pullRequestFilter = new PullRequestFilter(AssigneeFilter::everyone(), LinkedRepositoryFilter::ofRepository($repository));

    $assigneesFilter = $pullRequestFilter->assigneesFilter(
        PullRequest::query(),
        $this->application()->make(Translator::class),
    );

    $assigneeRouteParameters = new Assignee($pullRequest->source, $pullRequestAssignee->login)->routeParameters();
    $assigneeOption = $assigneesFilter->options->firstOrFail(static function (FilterOption $filterOption) use ($assigneeRouteParameters): bool {
        return $filterOption->queryParameters === $assigneeRouteParameters;
    });
    expect($assigneeOption->count)
        ->toBe(1);
});

test('assignees filter counts the pull requests of every assignee on a chosen assignee', function (): void {
    $pullRequest = PullRequest::factory()->create();
    $pullRequestAssignee = PullRequestAssignee::factory()->create(['pull_request_id' => $pullRequest->id]);
    $pullRequestFilter = new PullRequestFilter(
        AssigneeFilter::onAssignee(new Assignee(fake()->slug(), fake()->unique()->userName())),
        LinkedRepositoryFilter::everyRepository(),
    );

    $assigneesFilter = $pullRequestFilter->assigneesFilter(
        PullRequest::query(),
        $this->application()->make(Translator::class),
    );

    $assigneeRouteParameters = new Assignee($pullRequest->source, $pullRequestAssignee->login)->routeParameters();
    $assigneeOption = $assigneesFilter->options->firstOrFail(static function (FilterOption $filterOption) use ($assigneeRouteParameters): bool {
        return $filterOption->queryParameters === $assigneeRouteParameters;
    });
    expect($assigneeOption->count)
        ->toBe(1);
});

test('repositories filter counts only the pull requests of the chosen assignee', function (): void {
    $repository = Repository::factory()->create();
    $assignedPullRequest = PullRequest::factory()->create(['repository_id' => $repository->id]);
    $pullRequestAssignee = PullRequestAssignee::factory()->create(['pull_request_id' => $assignedPullRequest->id]);
    PullRequest::factory()->create(['repository_id' => $repository->id]);
    $pullRequestFilter = new PullRequestFilter(
        AssigneeFilter::onAssignee(new Assignee($assignedPullRequest->source, $pullRequestAssignee->login)),
        LinkedRepositoryFilter::everyRepository(),
    );

    $repositoriesFilter = $pullRequestFilter->repositoriesFilter(
        PullRequest::query(),
        $this->application()->make(Translator::class),
    );

    $repositoryOption = $repositoriesFilter->options->firstOrFail(static function (FilterOption $filterOption) use ($repository): bool {
        return $filterOption->queryParameters === LinkedRepositoryFilter::repositoryRouteParameters($repository);
    });
    expect($repositoryOption->count)
        ->toBe(1);
});

test('repositories filter counts the pull requests of every repository on a chosen repository', function (): void {
    $otherRepository = Repository::factory()->create();
    PullRequest::factory()->create(['repository_id' => $otherRepository->id]);
    $pullRequestFilter = new PullRequestFilter(
        AssigneeFilter::everyone(),
        LinkedRepositoryFilter::ofRepository(Repository::factory()->create()),
    );

    $repositoriesFilter = $pullRequestFilter->repositoriesFilter(
        PullRequest::query(),
        $this->application()->make(Translator::class),
    );

    $otherRepositoryOption = $repositoriesFilter->options->firstOrFail(static function (FilterOption $filterOption) use ($otherRepository): bool {
        return $filterOption->queryParameters === LinkedRepositoryFilter::repositoryRouteParameters($otherRepository);
    });
    expect($otherRepositoryOption->count)
        ->toBe(1);
});
