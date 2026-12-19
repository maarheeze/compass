<?php

declare(strict_types=1);

use Illuminate\Database\Connection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Maarheeze\Compass\Collector\Issues\IssuePriority;
use Maarheeze\Compass\Collector\Issues\IssueType;
use Maarheeze\Compass\Http\AssigneeFilter;
use Maarheeze\Compass\Http\IssuePriorityFilter;
use Maarheeze\Compass\Http\IssueTypeFilter;
use Maarheeze\Compass\Http\LinkedRepositoryFilter;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Issue;
use Maarheeze\Compass\Models\IssueAssignee;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;
use Maarheeze\Compass\View\Filter;
use Maarheeze\Compass\View\FilterOption;
use Webmozart\Assert\Assert;

test('index contains the open issues', function (): void {
    $issue = Issue::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ISSUES));

    $response->assertViewHas('issues', static function (LengthAwarePaginator $viewIssues) use ($issue): bool {
        return Assert::isInstanceOf($viewIssues->sole(), Issue::class)->is($issue);
    });
});

test('index on an assignee contains only the issues assigned to them', function (): void {
    $issue = Issue::factory()->create();
    $assignee = IssueAssignee::factory()->create(['issue_id' => $issue->id]);
    IssueAssignee::factory()->create(['login' => fake()->unique()->userName()]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ISSUES, [
        'source' => $issue->source,
        'assignee' => $assignee->login,
    ]));

    $response->assertViewHas(
        'issues',
        static function (LengthAwarePaginator $viewIssues) use ($issue): bool {
            return Assert::isInstanceOf($viewIssues->sole(), Issue::class)->is($issue);
        },
    );
});

test('index on an assignee contains an assignees filter with the assignees of all open issues', function (): void {
    $issue = Issue::factory()->create();
    $assignee = IssueAssignee::factory()->create(['issue_id' => $issue->id]);
    $otherAssignee = IssueAssignee::factory()->create(['login' => fake()->unique()->userName()]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ISSUES, [
        'source' => $issue->source,
        'assignee' => $assignee->login,
    ]));

    $response->assertViewHas('assigneesFilter', static function (Filter $viewAssigneesFilter) use ($otherAssignee): bool {
        return $viewAssigneesFilter->options->contains('label', $otherAssignee->login);
    });
});

test('index on unassigned contains only the issues without an assignee', function (): void {
    $unassignedIssue = Issue::factory()->create();
    IssueAssignee::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ISSUES, AssigneeFilter::unassignedRouteParameters()));

    $response->assertViewHas('issues', static function (LengthAwarePaginator $viewIssues) use ($unassignedIssue): bool {
        return Assert::isInstanceOf($viewIssues->sole(), Issue::class)->is($unassignedIssue);
    });
});

test('index refuses an unassigned value other than true', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ISSUES, [AssigneeFilter::UNASSIGNED_PARAMETER => fake()->word()]));

    $response->assertInvalid(AssigneeFilter::UNASSIGNED_PARAMETER);
});

test('index refuses an assignee without a source', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ISSUES, ['assignee' => fake()->userName()]));

    $response->assertInvalid('source');
});

test('index orders the issues by the configured issue type order', function (): void {
    $featureIssue = Issue::factory()->create(['type' => IssueType::FEATURE]);
    $bugIssue = Issue::factory()->create(['type' => IssueType::BUG]);
    $this->setConfiguration('compass.issue_type_order', [IssueType::BUG, IssueType::FEATURE]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ISSUES));

    $response->assertViewHas(
        'issues',
        static function (LengthAwarePaginator $viewIssues) use ($bugIssue, $featureIssue): bool {
            return Assert::isInstanceOf($viewIssues->getCollection()->first(), Issue::class)->is($bugIssue)
                && Assert::isInstanceOf($viewIssues->getCollection()->last(), Issue::class)->is($featureIssue);
        },
    );
});

test('index on an issue type contains only the issues of that type', function (): void {
    $bugIssue = Issue::factory()->create(['type' => IssueType::BUG]);
    Issue::factory()->create(['type' => fake()->randomElement([IssueType::FEATURE, IssueType::TASK, null])]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ISSUES, IssueTypeFilter::issueTypeRouteParameters(IssueType::BUG)));

    $response->assertViewHas('issues', static function (LengthAwarePaginator $viewIssues) use ($bugIssue): bool {
        return Assert::isInstanceOf($viewIssues->sole(), Issue::class)->is($bugIssue);
    });
});

test('index on untyped contains only the issues without a type', function (): void {
    $untypedIssue = Issue::factory()->create(['type' => null]);
    Issue::factory()->create(['type' => Assert::isInstanceOf(fake()->randomElement(IssueType::cases()), IssueType::class)]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ISSUES, IssueTypeFilter::untypedRouteParameters()));

    $response->assertViewHas('issues', static function (LengthAwarePaginator $viewIssues) use ($untypedIssue): bool {
        return Assert::isInstanceOf($viewIssues->sole(), Issue::class)->is($untypedIssue);
    });
});

test('index on an issue type and an assignee contains only the issues of both', function (): void {
    $issue = Issue::factory()->create(['type' => IssueType::BUG]);
    $assignee = IssueAssignee::factory()->create(['issue_id' => $issue->id]);
    Issue::factory()->create(['type' => IssueType::BUG]);
    $otherTypeIssue = Issue::factory()->create([
        'source' => $issue->source,
        'type' => IssueType::FEATURE,
    ]);
    IssueAssignee::factory()->create([
        'issue_id' => $otherTypeIssue->id,
        'login' => $assignee->login,
    ]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ISSUES, [
        'source' => $issue->source,
        'assignee' => $assignee->login,
        ...IssueTypeFilter::issueTypeRouteParameters(IssueType::BUG),
    ]));

    $response->assertViewHas('issues', static function (LengthAwarePaginator $viewIssues) use ($issue): bool {
        return Assert::isInstanceOf($viewIssues->sole(), Issue::class)->is($issue);
    });
});

test('index on an issue type contains an issue types filter counting all open issues', function (): void {
    Issue::factory()->create(['type' => IssueType::FEATURE]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ISSUES, IssueTypeFilter::issueTypeRouteParameters(IssueType::BUG)));

    $response->assertViewHas('issueTypesFilter', static function (Filter $viewIssueTypesFilter): bool {
        $featureQueryParameters = IssueTypeFilter::issueTypeRouteParameters(IssueType::FEATURE);
        $featureOption = $viewIssueTypesFilter->options->firstOrFail(
            static function (FilterOption $filterOption) use ($featureQueryParameters): bool {
                return $filterOption->queryParameters === $featureQueryParameters;
            },
        );

        return $featureOption->count === 1;
    });
});

test('index refuses an unknown issue type', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ISSUES, [IssueTypeFilter::TYPE_PARAMETER => fake()->word()]));

    $response->assertInvalid(IssueTypeFilter::TYPE_PARAMETER);
});

test('index refuses an untyped value other than true', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ISSUES, [IssueTypeFilter::UNTYPED_PARAMETER => fake()->word()]));

    $response->assertInvalid(IssueTypeFilter::UNTYPED_PARAMETER);
});

test('index on an issue priority contains only the issues of that priority', function (): void {
    [$issuePriority, $otherIssuePriority] = new Collection(IssuePriority::cases())->random(2)->all();
    $issueOfPriority = Issue::factory()->create(['priority' => $issuePriority]);
    Issue::factory()->create(['priority' => fake()->randomElement([$otherIssuePriority, null])]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ISSUES, IssuePriorityFilter::issuePriorityRouteParameters($issuePriority)));

    $response->assertViewHas('issues', static function (LengthAwarePaginator $viewIssues) use ($issueOfPriority): bool {
        return Assert::isInstanceOf($viewIssues->sole(), Issue::class)->is($issueOfPriority);
    });
});

test('index on unprioritised contains only the issues without a priority', function (): void {
    $unprioritisedIssue = Issue::factory()->create(['priority' => null]);
    Issue::factory()->create(['priority' => Assert::isInstanceOf(fake()->randomElement(IssuePriority::cases()), IssuePriority::class)]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ISSUES, IssuePriorityFilter::unprioritisedRouteParameters()));

    $response->assertViewHas('issues', static function (LengthAwarePaginator $viewIssues) use ($unprioritisedIssue): bool {
        return Assert::isInstanceOf($viewIssues->sole(), Issue::class)->is($unprioritisedIssue);
    });
});

test('index on an issue priority contains an issue priorities filter counting all open issues', function (): void {
    [$issuePriority, $otherIssuePriority] = new Collection(IssuePriority::cases())->random(2)->all();
    Issue::factory()->create(['priority' => $otherIssuePriority]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ISSUES, IssuePriorityFilter::issuePriorityRouteParameters($issuePriority)));

    $response->assertViewHas('issuePrioritiesFilter', static function (Filter $viewIssuePrioritiesFilter) use ($otherIssuePriority): bool {
        $otherIssuePriorityQueryParameters = IssuePriorityFilter::issuePriorityRouteParameters($otherIssuePriority);
        $otherIssuePriorityOption = $viewIssuePrioritiesFilter->options->firstOrFail(
            static function (FilterOption $filterOption) use ($otherIssuePriorityQueryParameters): bool {
                return $filterOption->queryParameters === $otherIssuePriorityQueryParameters;
            },
        );

        return $otherIssuePriorityOption->count === 1;
    });
});

test('index refuses an unknown issue priority', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ISSUES, [IssuePriorityFilter::PRIORITY_PARAMETER => fake()->word()]));

    $response->assertInvalid(IssuePriorityFilter::PRIORITY_PARAMETER);
});

test('index refuses an unprioritised value other than true', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ISSUES, [IssuePriorityFilter::UNPRIORITISED_PARAMETER => fake()->word()]));

    $response->assertInvalid(IssuePriorityFilter::UNPRIORITISED_PARAMETER);
});

test('index on a repository contains only the issues of that repository', function (): void {
    $repository = Repository::factory()->create();
    $issueOfRepository = Issue::factory()->create(['repository_id' => $repository->id]);
    Issue::factory()->create(['repository_id' => fake()->randomElement([Repository::factory(), null])]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ISSUES, LinkedRepositoryFilter::repositoryRouteParameters($repository)));

    $response->assertViewHas('issues', static function (LengthAwarePaginator $viewIssues) use ($issueOfRepository): bool {
        return Assert::isInstanceOf($viewIssues->sole(), Issue::class)->is($issueOfRepository);
    });
});

test('index on without repository contains only the issues not linked to a repository', function (): void {
    $issueWithoutRepository = Issue::factory()->create(['repository_id' => null]);
    Issue::factory()->create(['repository_id' => Repository::factory()]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ISSUES, LinkedRepositoryFilter::withoutRepositoryRouteParameters()));

    $response->assertViewHas('issues', static function (LengthAwarePaginator $viewIssues) use ($issueWithoutRepository): bool {
        return Assert::isInstanceOf($viewIssues->sole(), Issue::class)->is($issueWithoutRepository);
    });
});

test('index on a repository contains a repositories filter counting all open issues', function (): void {
    $otherRepository = Repository::factory()->create();
    Issue::factory()->create(['repository_id' => $otherRepository->id]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ISSUES, LinkedRepositoryFilter::repositoryRouteParameters(Repository::factory()->create())));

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

    $response = $this->get(route(RouteName::ISSUES, [LinkedRepositoryFilter::REPOSITORY_PARAMETER => fake()->uuid()]));

    $response->assertInvalid(LinkedRepositoryFilter::REPOSITORY_PARAMETER);
});

test('index refuses a without repository value other than true', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ISSUES, [LinkedRepositoryFilter::WITHOUT_REPOSITORY_PARAMETER => fake()->word()]));

    $response->assertInvalid(LinkedRepositoryFilter::WITHOUT_REPOSITORY_PARAMETER);
});

test('index runs no more queries for three issues than for one', function (): void {
    $source = fake()->slug();
    Issue::factory()->create(['source' => $source, 'repository_id' => Repository::factory()]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);
    $connection = $this->application()->make(Connection::class);
    $connection->enableQueryLog();
    $this->get(route(RouteName::ISSUES));
    $queryCountForOneIssue = count($connection->getQueryLog());
    Issue::factory()
        ->count(2)
        ->create(['source' => $source, 'repository_id' => Repository::factory()]);
    $connection->flushQueryLog();

    $this->get(route(RouteName::ISSUES));

    expect(count($connection->getQueryLog()))
        ->toBeLessThanOrEqual($queryCountForOneIssue);
});

test('index shows the configured number of issues per page', function (): void {
    $itemsPerPage = fake()->numberBetween(1, 100);
    $this->setConfiguration('compass.items_per_page', $itemsPerPage);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ISSUES));

    $response->assertViewHas('issues', static function (LengthAwarePaginator $viewIssues) use ($itemsPerPage): bool {
        return $viewIssues->perPage() === $itemsPerPage;
    });
});

test('index on an assignee keeps the assignee on the other pages', function (): void {
    $issue = Issue::factory()->create();
    $assignee = IssueAssignee::factory()->create(['issue_id' => $issue->id]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::ISSUES, [
        'source' => $issue->source,
        'assignee' => $assignee->login,
    ]));

    $response->assertViewHas('issues', static function (LengthAwarePaginator $viewIssues) use ($issue, $assignee): bool {
        return $viewIssues->url(2) === route(RouteName::ISSUES, [
            'source' => $issue->source,
            'assignee' => $assignee->login,
            'page' => 2,
        ]);
    });
});
