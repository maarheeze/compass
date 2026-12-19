<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Maarheeze\Compass\Collections\FilterOptionCollection;
use Maarheeze\Compass\Http\LinkedRepositoryFilter;
use Maarheeze\Compass\Models\Issue;
use Maarheeze\Compass\Models\PullRequest;
use Maarheeze\Compass\Models\Repository;

test('repositories filter is filtered on the repository or on without repository', function (): void {
    $repositoriesFilter = LinkedRepositoryFilter::repositoriesFilter(
        new FilterOptionCollection(),
        $this->application()->make(Translator::class),
    );

    expect($repositoriesFilter->parameterNames)
        ->toBe([LinkedRepositoryFilter::REPOSITORY_PARAMETER, LinkedRepositoryFilter::WITHOUT_REPOSITORY_PARAMETER]);
});

test('repositories filter holds the repository filter options', function (): void {
    $repositoryFilterOptions = new FilterOptionCollection();

    $repositoriesFilter = LinkedRepositoryFilter::repositoriesFilter($repositoryFilterOptions, $this->application()->make(Translator::class));

    expect($repositoriesFilter->options)
        ->toBe($repositoryFilterOptions);
});

test('repository route parameters select the repository', function (): void {
    $repository = Repository::factory()->create();

    $repositoryRouteParameters = LinkedRepositoryFilter::repositoryRouteParameters($repository);

    expect($repositoryRouteParameters)
        ->toBe([LinkedRepositoryFilter::REPOSITORY_PARAMETER => $repository->id->toString()]);
});

test('without repository route parameters select without repository', function (): void {
    $withoutRepositoryRouteParameters = LinkedRepositoryFilter::withoutRepositoryRouteParameters();

    expect($withoutRepositoryRouteParameters)
        ->toBe([LinkedRepositoryFilter::WITHOUT_REPOSITORY_PARAMETER => LinkedRepositoryFilter::WITHOUT_REPOSITORY_VALUE]);
});

test('issues of every repository are all the issues', function (): void {
    $issues = Issue::factory()
        ->count(2)
        ->create();
    $linkedRepositoryFilter = LinkedRepositoryFilter::everyRepository();

    $filteredIssues = $linkedRepositoryFilter->issues(Issue::query())->get();

    expect($filteredIssues->modelKeys())
        ->toEqualCanonicalizing($issues->modelKeys());
});

test('issues of a repository are the issues of that repository', function (): void {
    $repository = Repository::factory()->create();
    $issueOfRepository = Issue::factory()->create(['repository_id' => $repository->id]);
    Issue::factory()->create(['repository_id' => fake()->randomElement([Repository::factory(), null])]);
    $linkedRepositoryFilter = LinkedRepositoryFilter::ofRepository($repository);

    $filteredIssues = $linkedRepositoryFilter->issues(Issue::query())->get();

    expect($filteredIssues->sole()->is($issueOfRepository))
        ->toBeTrue();
});

test('issues without repository are the issues not linked to a repository', function (): void {
    $issueWithoutRepository = Issue::factory()->create(['repository_id' => null]);
    Issue::factory()->create(['repository_id' => Repository::factory()]);
    $linkedRepositoryFilter = LinkedRepositoryFilter::withoutRepository();

    $filteredIssues = $linkedRepositoryFilter->issues(Issue::query())->get();

    expect($filteredIssues->sole()->is($issueWithoutRepository))
        ->toBeTrue();
});

test('pull requests of every repository are all the pull requests', function (): void {
    $pullRequests = PullRequest::factory()
        ->count(2)
        ->create();
    $linkedRepositoryFilter = LinkedRepositoryFilter::everyRepository();

    $filteredPullRequests = $linkedRepositoryFilter->pullRequests(PullRequest::query())->get();

    expect($filteredPullRequests->modelKeys())
        ->toEqualCanonicalizing($pullRequests->modelKeys());
});

test('pull requests of a repository are the pull requests of that repository', function (): void {
    $repository = Repository::factory()->create();
    $pullRequestOfRepository = PullRequest::factory()->create(['repository_id' => $repository->id]);
    PullRequest::factory()->create(['repository_id' => fake()->randomElement([Repository::factory(), null])]);
    $linkedRepositoryFilter = LinkedRepositoryFilter::ofRepository($repository);

    $filteredPullRequests = $linkedRepositoryFilter->pullRequests(PullRequest::query())->get();

    expect($filteredPullRequests->sole()->is($pullRequestOfRepository))
        ->toBeTrue();
});

test('pull requests without repository are the pull requests not linked to a repository', function (): void {
    $pullRequestWithoutRepository = PullRequest::factory()->create(['repository_id' => null]);
    PullRequest::factory()->create(['repository_id' => Repository::factory()]);
    $linkedRepositoryFilter = LinkedRepositoryFilter::withoutRepository();

    $filteredPullRequests = $linkedRepositoryFilter->pullRequests(PullRequest::query())->get();

    expect($filteredPullRequests->sole()->is($pullRequestWithoutRepository))
        ->toBeTrue();
});
