<?php

declare(strict_types=1);

use Illuminate\Database\Connection;
use Illuminate\Pagination\LengthAwarePaginator;
use Maarheeze\Compass\Http\AssigneeFilter;
use Maarheeze\Compass\Http\LinkedRepositoryFilter;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\PullRequest;
use Maarheeze\Compass\Models\PullRequestAssignee;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;
use Maarheeze\Compass\View\Filter;
use Maarheeze\Compass\View\FilterOption;
use Webmozart\Assert\Assert;

test('index contains the open pull requests', function (): void {
    $pullRequest = PullRequest::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::PULL_REQUESTS));

    $response->assertViewHas(
        'pullRequests',
        static function (LengthAwarePaginator $viewPullRequests) use ($pullRequest): bool {
            return Assert::isInstanceOf($viewPullRequests->sole(), PullRequest::class)->is($pullRequest);
        },
    );
});

test('index on an assignee contains only the pull requests assigned to them', function (): void {
    $pullRequest = PullRequest::factory()->create();
    $assignee = PullRequestAssignee::factory()->create(['pull_request_id' => $pullRequest->id]);
    PullRequestAssignee::factory()->create(['login' => fake()->unique()->userName()]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::PULL_REQUESTS, [
        'source' => $pullRequest->source,
        'assignee' => $assignee->login,
    ]));

    $response->assertViewHas(
        'pullRequests',
        static function (LengthAwarePaginator $viewPullRequests) use ($pullRequest): bool {
            return Assert::isInstanceOf($viewPullRequests->sole(), PullRequest::class)->is($pullRequest);
        },
    );
});

test('index on an assignee contains an assignees filter with the assignees of all open pull requests', function (): void {
    $pullRequest = PullRequest::factory()->create();
    $assignee = PullRequestAssignee::factory()->create(['pull_request_id' => $pullRequest->id]);
    $otherAssignee = PullRequestAssignee::factory()->create(['login' => fake()->unique()->userName()]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::PULL_REQUESTS, [
        'source' => $pullRequest->source,
        'assignee' => $assignee->login,
    ]));

    $response->assertViewHas('assigneesFilter', static function (Filter $viewAssigneesFilter) use ($otherAssignee): bool {
        return $viewAssigneesFilter->options->contains('label', $otherAssignee->login);
    });
});

test('index on unassigned contains only the pull requests without an assignee', function (): void {
    $unassignedPullRequest = PullRequest::factory()->create();
    PullRequestAssignee::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::PULL_REQUESTS, AssigneeFilter::unassignedRouteParameters()));

    $response->assertViewHas('pullRequests', static function (LengthAwarePaginator $viewPullRequests) use ($unassignedPullRequest): bool {
        return Assert::isInstanceOf($viewPullRequests->sole(), PullRequest::class)->is($unassignedPullRequest);
    });
});

test('index refuses an unassigned value other than true', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::PULL_REQUESTS, [AssigneeFilter::UNASSIGNED_PARAMETER => fake()->word()]));

    $response->assertInvalid(AssigneeFilter::UNASSIGNED_PARAMETER);
});

test('index refuses an assignee without a source', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::PULL_REQUESTS, ['assignee' => fake()->userName()]));

    $response->assertInvalid('source');
});

test('index on a repository contains only the pull requests of that repository', function (): void {
    $repository = Repository::factory()->create();
    $pullRequestOfRepository = PullRequest::factory()->create(['repository_id' => $repository->id]);
    PullRequest::factory()->create(['repository_id' => fake()->randomElement([Repository::factory(), null])]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::PULL_REQUESTS, LinkedRepositoryFilter::repositoryRouteParameters($repository)));

    $response->assertViewHas(
        'pullRequests',
        static function (LengthAwarePaginator $viewPullRequests) use ($pullRequestOfRepository): bool {
            return Assert::isInstanceOf($viewPullRequests->sole(), PullRequest::class)->is($pullRequestOfRepository);
        },
    );
});

test('index on without repository contains only the pull requests not linked to a repository', function (): void {
    $pullRequestWithoutRepository = PullRequest::factory()->create(['repository_id' => null]);
    PullRequest::factory()->create(['repository_id' => Repository::factory()]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::PULL_REQUESTS, LinkedRepositoryFilter::withoutRepositoryRouteParameters()));

    $response->assertViewHas(
        'pullRequests',
        static function (LengthAwarePaginator $viewPullRequests) use ($pullRequestWithoutRepository): bool {
            return Assert::isInstanceOf($viewPullRequests->sole(), PullRequest::class)->is($pullRequestWithoutRepository);
        },
    );
});

test('index on a repository contains a repositories filter counting all open pull requests', function (): void {
    $otherRepository = Repository::factory()->create();
    PullRequest::factory()->create(['repository_id' => $otherRepository->id]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::PULL_REQUESTS, LinkedRepositoryFilter::repositoryRouteParameters(Repository::factory()->create())));

    $response->assertViewHas('repositoriesFilter', static function (Filter $viewRepositoriesFilter) use ($otherRepository): bool {
        $otherRepositoryQueryParameters = LinkedRepositoryFilter::repositoryRouteParameters($otherRepository);
        $otherRepositoryOption = $viewRepositoriesFilter->options->firstOrFail(
            static function (FilterOption $filterOption) use ($otherRepositoryQueryParameters): bool {
                return $filterOption->queryParameters === $otherRepositoryQueryParameters;
            },
        );

        return $otherRepositoryOption->count === 1;
    });
});

test('index refuses an unknown repository', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::PULL_REQUESTS, [LinkedRepositoryFilter::REPOSITORY_PARAMETER => fake()->uuid()]));

    $response->assertInvalid(LinkedRepositoryFilter::REPOSITORY_PARAMETER);
});

test('index refuses a without repository value other than true', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::PULL_REQUESTS, [LinkedRepositoryFilter::WITHOUT_REPOSITORY_PARAMETER => fake()->word()]));

    $response->assertInvalid(LinkedRepositoryFilter::WITHOUT_REPOSITORY_PARAMETER);
});

test('index runs no more queries for three pull requests than for one', function (): void {
    $source = fake()->slug();
    PullRequest::factory()->create(['source' => $source, 'repository_id' => Repository::factory()]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    $connection = $this->application()->make(Connection::class);
    $connection->enableQueryLog();
    $this->get(route(RouteName::PULL_REQUESTS));
    $queryCountForOnePullRequest = count($connection->getQueryLog());
    PullRequest::factory()
        ->count(2)
        ->create(['source' => $source, 'repository_id' => Repository::factory()]);
    $connection->flushQueryLog();

    $this->get(route(RouteName::PULL_REQUESTS));

    expect(count($connection->getQueryLog()))
        ->toBeLessThanOrEqual($queryCountForOnePullRequest);
});

test('index shows the configured number of pull requests per page', function (): void {
    $itemsPerPage = fake()->numberBetween(1, 100);
    $this->setConfiguration('compass.items_per_page', $itemsPerPage);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::PULL_REQUESTS));

    $response->assertViewHas('pullRequests', static function (LengthAwarePaginator $viewPullRequests) use ($itemsPerPage): bool {
        return $viewPullRequests->perPage() === $itemsPerPage;
    });
});

test('index on an assignee keeps the assignee on the other pages', function (): void {
    $pullRequest = PullRequest::factory()->create();
    $assignee = PullRequestAssignee::factory()->create(['pull_request_id' => $pullRequest->id]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::PULL_REQUESTS, [
        'source' => $pullRequest->source,
        'assignee' => $assignee->login,
    ]));

    $response->assertViewHas('pullRequests', static function (LengthAwarePaginator $viewPullRequests) use ($pullRequest, $assignee): bool {
        return $viewPullRequests->url(2) === route(RouteName::PULL_REQUESTS, [
            'source' => $pullRequest->source,
            'assignee' => $assignee->login,
            'page' => 2,
        ]);
    });
});
