<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Support\Collection;
use Maarheeze\Compass\Http\Assignee;
use Maarheeze\Compass\Http\AssigneeFilter;
use Maarheeze\Compass\Http\ItemsPerPage;
use Maarheeze\Compass\Http\LinkedRepositoryFilter;
use Maarheeze\Compass\Models\PullRequest;
use Maarheeze\Compass\Models\PullRequestAssignee;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\View\FilterOption;
use Maarheeze\Uuid\Uuid;

test('not returned by run keeps a pullRequest returned by another run', function (): void {
    $pullRequest = PullRequest::factory()->create();

    $pullRequestsNotReturnedByRun = PullRequest::query()
        ->notReturnedByRun(Uuid::generate())
        ->get();

    expect($pullRequestsNotReturnedByRun->sole()->is($pullRequest))
        ->toBeTrue();
});

test('not returned by run leaves out a pullRequest returned by the run', function (): void {
    $pullRequest = PullRequest::factory()->create();

    $pullRequestsNotReturnedByRun = PullRequest::query()
        ->notReturnedByRun($pullRequest->run_id)
        ->get();

    expect($pullRequestsNotReturnedByRun)
        ->toBeEmpty();
});

test('of external ids keeps a pullRequest with one of the ids', function (): void {
    $pullRequest = PullRequest::factory()->create();

    $pullRequestsOfExternalIds = PullRequest::query()
        ->ofExternalIds(new Collection([$pullRequest->external_id]))
        ->get();

    expect($pullRequestsOfExternalIds->sole()->is($pullRequest))
        ->toBeTrue();
});

test('of external ids leaves out a pullRequest with another id', function (): void {
    PullRequest::factory()->create();

    $pullRequestsOfExternalIds = PullRequest::query()
        ->ofExternalIds(new Collection([fake()->unique()->sha1()]))
        ->get();

    expect($pullRequestsOfExternalIds)
        ->toBeEmpty();
});

test('latest opened orders the pull requests from the most recently opened', function (): void {
    $olderPullRequest = PullRequest::factory()->create(['opened_at' => fake()->dateTimeBetween('-2 years', '-1 year')]);
    $newerPullRequest = PullRequest::factory()->create(['opened_at' => fake()->dateTimeBetween('-1 year')]);

    $pullRequestsLatestOpened = PullRequest::query()
        ->latestOpened()
        ->get();

    expect($pullRequestsLatestOpened->modelKeys())
        ->toEqual([$newerPullRequest->id, $olderPullRequest->id]);
});

test('of source keeps a pull request of the source', function (): void {
    $pullRequestOfSource = PullRequest::factory()->create();

    $pullRequestsOfSource = PullRequest::query()
        ->ofSource($pullRequestOfSource->source)
        ->get();

    expect($pullRequestsOfSource->sole()->is($pullRequestOfSource))
        ->toBeTrue();
});

test('of source leaves out a pull request of another source', function (): void {
    PullRequest::factory()->create(['source' => fake()->unique()->slug()]);

    $pullRequestsOfSource = PullRequest::query()
        ->ofSource(fake()->unique()->slug())
        ->get();

    expect($pullRequestsOfSource)
        ->toBeEmpty();
});

test('listed is the pull requests opened latest first', function (): void {
    $olderPullRequest = PullRequest::factory()->create(['opened_at' => fake()->dateTimeBetween('-2 months', '-1 month')]);
    $newerPullRequest = PullRequest::factory()->create(['opened_at' => fake()->dateTimeBetween('-1 week')]);

    $listedPullRequests = PullRequest::query()->listed();

    expect($listedPullRequests->modelKeys())
        ->toEqual([$newerPullRequest->getKey(), $olderPullRequest->getKey()]);
});

test('assigned to keeps a pull request assigned to the assignee', function (): void {
    $pullRequest = PullRequest::factory()->create();
    $pullRequestAssignee = PullRequestAssignee::factory()->create(['pull_request_id' => $pullRequest->id]);

    $pullRequestsAssignedTo = PullRequest::query()
        ->assignedTo(new Assignee($pullRequest->source, $pullRequestAssignee->login))
        ->get();

    expect($pullRequestsAssignedTo->sole()->is($pullRequest))
        ->toBeTrue();
});

test('assigned to leaves out a pull request assigned to someone else', function (): void {
    $pullRequest = PullRequest::factory()->create();
    PullRequestAssignee::factory()->create(['pull_request_id' => $pullRequest->id, 'login' => fake()->unique()->userName()]);

    $pullRequestsAssignedTo = PullRequest::query()
        ->assignedTo(new Assignee($pullRequest->source, fake()->unique()->userName()))
        ->get();

    expect($pullRequestsAssignedTo)
        ->toBeEmpty();
});

test('assigned to leaves out a pull request assigned to the same login of another source', function (): void {
    $pullRequest = PullRequest::factory()->create(['source' => fake()->unique()->slug()]);
    $pullRequestAssignee = PullRequestAssignee::factory()->create(['pull_request_id' => $pullRequest->id]);

    $pullRequestsAssignedTo = PullRequest::query()
        ->assignedTo(new Assignee(fake()->unique()->slug(), $pullRequestAssignee->login))
        ->get();

    expect($pullRequestsAssignedTo)
        ->toBeEmpty();
});

test('unassigned keeps a pull request without an assignee', function (): void {
    $unassignedPullRequest = PullRequest::factory()->create();

    $unassignedPullRequests = PullRequest::query()
        ->unassigned()
        ->get();

    expect($unassignedPullRequests->sole()->is($unassignedPullRequest))
        ->toBeTrue();
});

test('unassigned leaves out a pull request with an assignee', function (): void {
    PullRequestAssignee::factory()->create();

    $unassignedPullRequests = PullRequest::query()
        ->unassigned()
        ->get();

    expect($unassignedPullRequests)
        ->toBeEmpty();
});

test('listed page is the pull requests opened latest first', function (): void {
    $olderPullRequest = PullRequest::factory()->create(['opened_at' => fake()->dateTimeBetween('-2 months', '-1 month')]);
    $newerPullRequest = PullRequest::factory()->create(['opened_at' => fake()->dateTimeBetween('-1 week')]);

    $listedPullRequestsPage = PullRequest::query()->listedPage(new ItemsPerPage(fake()->numberBetween(2, 100)));

    expect($listedPullRequestsPage->getCollection()->modelKeys())
        ->toEqual([$newerPullRequest->getKey(), $olderPullRequest->getKey()]);
});

test('listed page has the given number of pull requests per page', function (): void {
    $itemsPerPage = fake()->numberBetween(1, 100);

    $listedPullRequestsPage = PullRequest::query()->listedPage(new ItemsPerPage($itemsPerPage));

    expect($listedPullRequestsPage->perPage())
        ->toBe($itemsPerPage);
});

test('assignee filter options count the pull requests per assignee', function (): void {
    $source = fake()->slug();
    $login = fake()->userName();
    $avatarUrl = fake()->imageUrl();
    $pullRequest = PullRequest::factory()->create(['source' => $source]);
    $otherPullRequest = PullRequest::factory()->create(['source' => $source]);
    PullRequestAssignee::factory()->create(['pull_request_id' => $pullRequest->id, 'login' => $login, 'avatar_url' => $avatarUrl]);
    PullRequestAssignee::factory()->create(['pull_request_id' => $otherPullRequest->id, 'login' => $login, 'avatar_url' => $avatarUrl]);

    $assigneeFilterOptions = PullRequest::query()->assigneeFilterOptions($this->application()->make(Translator::class));

    expect($assigneeFilterOptions->all())
        ->toEqual([
            new FilterOption('Unassigned', 0, AssigneeFilter::unassignedRouteParameters(), null),
            new FilterOption($login, 2, new Assignee($source, $login)->routeParameters(), $avatarUrl),
        ]);
});

test('assignee filter options start with the pull requests without an assignee', function (): void {
    PullRequestAssignee::factory()->create();
    PullRequest::factory()->create();

    $assigneeFilterOptions = PullRequest::query()->assigneeFilterOptions($this->application()->make(Translator::class));

    expect($assigneeFilterOptions->first())
        ->toEqual(new FilterOption('Unassigned', 1, AssigneeFilter::unassignedRouteParameters(), null));
});

test('of repository keeps a pull request of the repository', function (): void {
    $repository = Repository::factory()->create();
    $pullRequestOfRepository = PullRequest::factory()->create(['repository_id' => $repository->id]);

    $pullRequestsOfRepository = PullRequest::query()
        ->ofRepository($repository)
        ->get();

    expect($pullRequestsOfRepository->sole()->is($pullRequestOfRepository))
        ->toBeTrue();
});

test('of repository leaves out a pull request of another repository', function (): void {
    PullRequest::factory()->create(['repository_id' => Repository::factory()]);

    $pullRequestsOfRepository = PullRequest::query()
        ->ofRepository(Repository::factory()->create())
        ->get();

    expect($pullRequestsOfRepository)
        ->toBeEmpty();
});

test('of repository leaves out a pull request without a repository', function (): void {
    PullRequest::factory()->create(['repository_id' => null]);

    $pullRequestsOfRepository = PullRequest::query()
        ->ofRepository(Repository::factory()->create())
        ->get();

    expect($pullRequestsOfRepository)
        ->toBeEmpty();
});

test('without repository keeps a pull request not linked to a repository', function (): void {
    $pullRequestWithoutRepository = PullRequest::factory()->create(['repository_id' => null]);

    $pullRequestsWithoutRepository = PullRequest::query()
        ->withoutRepository()
        ->get();

    expect($pullRequestsWithoutRepository->sole()->is($pullRequestWithoutRepository))
        ->toBeTrue();
});

test('without repository leaves out a pull request linked to a repository', function (): void {
    PullRequest::factory()->create(['repository_id' => Repository::factory()]);

    $pullRequestsWithoutRepository = PullRequest::query()
        ->withoutRepository()
        ->get();

    expect($pullRequestsWithoutRepository)
        ->toBeEmpty();
});

test('repository filter options count the pull requests without a repository, then those per repository by name', function (): void {
    $repository = Repository::factory()->create(['name' => 'beta']);
    $otherRepository = Repository::factory()->create(['name' => 'alpha']);
    PullRequest::factory()
        ->count(2)
        ->create(['repository_id' => $repository->id]);
    PullRequest::factory()->create(['repository_id' => $otherRepository->id]);
    PullRequest::factory()->create(['repository_id' => null]);

    $repositoryFilterOptions = PullRequest::query()->repositoryFilterOptions($this->application()->make(Translator::class));

    expect($repositoryFilterOptions->all())
        ->toEqual([
            new FilterOption('No repository', 1, LinkedRepositoryFilter::withoutRepositoryRouteParameters(), null),
            new FilterOption('alpha', 1, LinkedRepositoryFilter::repositoryRouteParameters($otherRepository), null),
            new FilterOption('beta', 2, LinkedRepositoryFilter::repositoryRouteParameters($repository), null),
        ]);
});

test('repository filter options leave out without repository and the repositories without pull requests', function (): void {
    $repository = Repository::factory()->create();
    PullRequest::factory()->create(['repository_id' => $repository->id]);
    Repository::factory()->create();

    $repositoryFilterOptions = PullRequest::query()->repositoryFilterOptions($this->application()->make(Translator::class));

    expect($repositoryFilterOptions->all())
        ->toEqual([
            new FilterOption($repository->name, 1, LinkedRepositoryFilter::repositoryRouteParameters($repository), null),
        ]);
});
