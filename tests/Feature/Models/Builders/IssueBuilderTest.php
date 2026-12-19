<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Support\Collection;
use Maarheeze\Compass\Collector\Issues\IssuePriority;
use Maarheeze\Compass\Collector\Issues\IssueType;
use Maarheeze\Compass\Http\Assignee;
use Maarheeze\Compass\Http\AssigneeFilter;
use Maarheeze\Compass\Http\IssuePriorityFilter;
use Maarheeze\Compass\Http\IssueTypeFilter;
use Maarheeze\Compass\Http\IssueTypeOrder;
use Maarheeze\Compass\Http\ItemsPerPage;
use Maarheeze\Compass\Http\LinkedRepositoryFilter;
use Maarheeze\Compass\Models\Issue;
use Maarheeze\Compass\Models\IssueAssignee;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\View\FilterOption;
use Maarheeze\Uuid\Uuid;
use Webmozart\Assert\Assert;

test('not returned by run keeps a issue returned by another run', function (): void {
    $issue = Issue::factory()->create();

    $issuesNotReturnedByRun = Issue::query()
        ->notReturnedByRun(Uuid::generate())
        ->get();

    expect($issuesNotReturnedByRun->sole()->is($issue))
        ->toBeTrue();
});

test('not returned by run leaves out a issue returned by the run', function (): void {
    $issue = Issue::factory()->create();

    $issuesNotReturnedByRun = Issue::query()
        ->notReturnedByRun($issue->run_id)
        ->get();

    expect($issuesNotReturnedByRun)
        ->toBeEmpty();
});

test('of external ids keeps a issue with one of the ids', function (): void {
    $issue = Issue::factory()->create();

    $issuesOfExternalIds = Issue::query()
        ->ofExternalIds(new Collection([$issue->external_id]))
        ->get();

    expect($issuesOfExternalIds->sole()->is($issue))
        ->toBeTrue();
});

test('of external ids leaves out a issue with another id', function (): void {
    Issue::factory()->create();

    $issuesOfExternalIds = Issue::query()
        ->ofExternalIds(new Collection([fake()->unique()->sha1()]))
        ->get();

    expect($issuesOfExternalIds)
        ->toBeEmpty();
});

test('oldest opened orders the issues from the first opened', function (): void {
    $newerIssue = Issue::factory()->create(['opened_at' => fake()->dateTimeBetween('-1 year')]);
    $olderIssue = Issue::factory()->create(['opened_at' => fake()->dateTimeBetween('-2 years', '-1 year')]);

    $issuesOldestOpened = Issue::query()
        ->oldestOpened()
        ->get();

    expect($issuesOldestOpened->modelKeys())
        ->toEqual([$olderIssue->id, $newerIssue->id]);
});

test('of source keeps a issue of the source', function (): void {
    $issueOfSource = Issue::factory()->create();

    $issuesOfSource = Issue::query()
        ->ofSource($issueOfSource->source)
        ->get();

    expect($issuesOfSource->sole()->is($issueOfSource))
        ->toBeTrue();
});

test('of source leaves out a issue of another source', function (): void {
    Issue::factory()->create(['source' => fake()->unique()->slug()]);

    $issuesOfSource = Issue::query()
        ->ofSource(fake()->unique()->slug())
        ->get();

    expect($issuesOfSource)
        ->toBeEmpty();
});

test('listed is the issues opened oldest first', function (): void {
    $newerIssue = Issue::factory()->create(['opened_at' => fake()->dateTimeBetween('-1 week')]);
    $olderIssue = Issue::factory()->create(['opened_at' => fake()->dateTimeBetween('-2 months', '-1 month')]);

    $listedIssues = Issue::query()->listed(new IssueTypeOrder([]));

    expect($listedIssues->modelKeys())
        ->toEqual([$olderIssue->getKey(), $newerIssue->getKey()]);
});

test('assigned to keeps an issue assigned to the assignee', function (): void {
    $issue = Issue::factory()->create();
    $issueAssignee = IssueAssignee::factory()->create(['issue_id' => $issue->id]);

    $issuesAssignedTo = Issue::query()
        ->assignedTo(new Assignee($issue->source, $issueAssignee->login))
        ->get();

    expect($issuesAssignedTo->sole()->is($issue))
        ->toBeTrue();
});

test('assigned to leaves out an issue assigned to someone else', function (): void {
    $issue = Issue::factory()->create();
    IssueAssignee::factory()->create(['issue_id' => $issue->id, 'login' => fake()->unique()->userName()]);

    $issuesAssignedTo = Issue::query()
        ->assignedTo(new Assignee($issue->source, fake()->unique()->userName()))
        ->get();

    expect($issuesAssignedTo)
        ->toBeEmpty();
});

test('assigned to leaves out an issue assigned to the same login of another source', function (): void {
    $issue = Issue::factory()->create(['source' => fake()->unique()->slug()]);
    $issueAssignee = IssueAssignee::factory()->create(['issue_id' => $issue->id]);

    $issuesAssignedTo = Issue::query()
        ->assignedTo(new Assignee(fake()->unique()->slug(), $issueAssignee->login))
        ->get();

    expect($issuesAssignedTo)
        ->toBeEmpty();
});

test('unassigned keeps an issue without an assignee', function (): void {
    $unassignedIssue = Issue::factory()->create();

    $unassignedIssues = Issue::query()
        ->unassigned()
        ->get();

    expect($unassignedIssues->sole()->is($unassignedIssue))
        ->toBeTrue();
});

test('unassigned leaves out an issue with an assignee', function (): void {
    IssueAssignee::factory()->create();

    $unassignedIssues = Issue::query()
        ->unassigned()
        ->get();

    expect($unassignedIssues)
        ->toBeEmpty();
});

test('listed is the issues of the ordered types first, in the order of their types', function (): void {
    $featureIssue = Issue::factory()->create(['type' => IssueType::FEATURE]);
    $bugIssue = Issue::factory()->create(['type' => IssueType::BUG]);

    $listedIssues = Issue::query()->listed(new IssueTypeOrder([IssueType::BUG, IssueType::FEATURE]));

    expect($listedIssues->modelKeys())
        ->toEqual([$bugIssue->getKey(), $featureIssue->getKey()]);
});

test('listed is the issues of every other type or without a type after the ordered ones', function (): void {
    $otherIssue = Issue::factory()->create([
        'type' => fake()->randomElement([IssueType::FEATURE, IssueType::TASK, null]),
        'opened_at' => fake()->dateTimeBetween('-2 months', '-1 month'),
    ]);
    $bugIssue = Issue::factory()->create([
        'type' => IssueType::BUG,
        'opened_at' => fake()->dateTimeBetween('-1 week'),
    ]);

    $listedIssues = Issue::query()->listed(new IssueTypeOrder([IssueType::BUG]));

    expect($listedIssues->modelKeys())
        ->toEqual([$bugIssue->getKey(), $otherIssue->getKey()]);
});

test('listed is the issues of one place in the order opened oldest first', function (): void {
    $newerIssue = Issue::factory()->create([
        'type' => IssueType::BUG,
        'opened_at' => fake()->dateTimeBetween('-1 week'),
    ]);
    $olderIssue = Issue::factory()->create([
        'type' => IssueType::BUG,
        'opened_at' => fake()->dateTimeBetween('-2 months', '-1 month'),
    ]);

    $listedIssues = Issue::query()->listed(new IssueTypeOrder([IssueType::BUG]));

    expect($listedIssues->modelKeys())
        ->toEqual([$olderIssue->getKey(), $newerIssue->getKey()]);
});

test('listed page is the issues of the ordered types first', function (): void {
    $featureIssue = Issue::factory()->create(['type' => IssueType::FEATURE]);
    $bugIssue = Issue::factory()->create(['type' => IssueType::BUG]);

    $listedIssuesPage = Issue::query()->listedPage(
        new ItemsPerPage(fake()->numberBetween(2, 100)),
        new IssueTypeOrder([IssueType::BUG, IssueType::FEATURE]),
    );

    expect($listedIssuesPage->getCollection()->modelKeys())
        ->toEqual([$bugIssue->getKey(), $featureIssue->getKey()]);
});

test('listed page is the issues opened oldest first', function (): void {
    $newerIssue = Issue::factory()->create(['opened_at' => fake()->dateTimeBetween('-1 week')]);
    $olderIssue = Issue::factory()->create(['opened_at' => fake()->dateTimeBetween('-2 months', '-1 month')]);

    $listedIssuesPage = Issue::query()->listedPage(
        new ItemsPerPage(fake()->numberBetween(2, 100)),
        new IssueTypeOrder([]),
    );

    expect($listedIssuesPage->getCollection()->modelKeys())
        ->toEqual([$olderIssue->getKey(), $newerIssue->getKey()]);
});

test('listed page has the given number of issues per page', function (): void {
    $itemsPerPage = fake()->numberBetween(1, 100);

    $listedIssuesPage = Issue::query()->listedPage(new ItemsPerPage($itemsPerPage), new IssueTypeOrder([]));

    expect($listedIssuesPage->perPage())
        ->toBe($itemsPerPage);
});

test('of issue type keeps an issue of the type', function (): void {
    $issueType = Assert::isInstanceOf(fake()->randomElement(IssueType::cases()), IssueType::class);
    $issueOfType = Issue::factory()->create(['type' => $issueType]);

    $issuesOfType = Issue::query()
        ->ofIssueType($issueType)
        ->get();

    expect($issuesOfType->sole()->is($issueOfType))
        ->toBeTrue();
});

test('of issue type leaves out an issue of another type or without one', function (?IssueType $otherIssueType): void {
    Issue::factory()->create(['type' => $otherIssueType]);

    $issuesOfType = Issue::query()
        ->ofIssueType(IssueType::BUG)
        ->get();

    expect($issuesOfType)
        ->toBeEmpty();
})->with([
    'another type' => [IssueType::FEATURE],
    'no type' => [null],
]);

test('untyped keeps an issue without a type', function (): void {
    $untypedIssue = Issue::factory()->create(['type' => null]);

    $untypedIssues = Issue::query()
        ->untyped()
        ->get();

    expect($untypedIssues->sole()->is($untypedIssue))
        ->toBeTrue();
});

test('untyped leaves out an issue with a type', function (): void {
    Issue::factory()->create(['type' => Assert::isInstanceOf(fake()->randomElement(IssueType::cases()), IssueType::class)]);

    $untypedIssues = Issue::query()
        ->untyped()
        ->get();

    expect($untypedIssues)
        ->toBeEmpty();
});

test('assignee filter options count the issues per assignee', function (): void {
    $source = fake()->slug();
    $login = fake()->userName();
    $avatarUrl = fake()->imageUrl();
    $issue = Issue::factory()->create(['source' => $source]);
    $otherIssue = Issue::factory()->create(['source' => $source]);
    IssueAssignee::factory()->create(['issue_id' => $issue->id, 'login' => $login, 'avatar_url' => $avatarUrl]);
    IssueAssignee::factory()->create(['issue_id' => $otherIssue->id, 'login' => $login, 'avatar_url' => $avatarUrl]);

    $assigneeFilterOptions = Issue::query()->assigneeFilterOptions($this->application()->make(Translator::class));

    expect($assigneeFilterOptions->all())
        ->toEqual([
            new FilterOption('Unassigned', 0, AssigneeFilter::unassignedRouteParameters(), null),
            new FilterOption($login, 2, new Assignee($source, $login)->routeParameters(), $avatarUrl),
        ]);
});

test('assignee filter options start with the issues without an assignee', function (): void {
    IssueAssignee::factory()->create();
    Issue::factory()->create();

    $assigneeFilterOptions = Issue::query()->assigneeFilterOptions($this->application()->make(Translator::class));

    expect($assigneeFilterOptions->first())
        ->toEqual(new FilterOption('Unassigned', 1, AssigneeFilter::unassignedRouteParameters(), null));
});

test('issue type filter options count the issues per type in display order, then those without one', function (): void {
    Issue::factory()
        ->count(2)
        ->create(['type' => IssueType::FEATURE]);
    Issue::factory()->create(['type' => null]);

    $issueTypeFilterOptions = Issue::query()->issueTypeFilterOptions($this->application()->make(Translator::class));

    expect($issueTypeFilterOptions->all())
        ->toEqual([
            new FilterOption('Bug', 0, IssueTypeFilter::issueTypeRouteParameters(IssueType::BUG), null),
            new FilterOption('Feature', 2, IssueTypeFilter::issueTypeRouteParameters(IssueType::FEATURE), null),
            new FilterOption('Task', 0, IssueTypeFilter::issueTypeRouteParameters(IssueType::TASK), null),
            new FilterOption('No type', 1, IssueTypeFilter::untypedRouteParameters(), null),
        ]);
});

test('of issue priority keeps an issue of the priority', function (): void {
    $issuePriority = Assert::isInstanceOf(fake()->randomElement(IssuePriority::cases()), IssuePriority::class);
    $issueOfPriority = Issue::factory()->create(['priority' => $issuePriority]);

    $issuesOfPriority = Issue::query()
        ->ofIssuePriority($issuePriority)
        ->get();

    expect($issuesOfPriority->sole()->is($issueOfPriority))
        ->toBeTrue();
});

test('of issue priority leaves out an issue of another priority or without one', function (?IssuePriority $otherIssuePriority): void {
    Issue::factory()->create(['priority' => $otherIssuePriority]);

    $issuesOfPriority = Issue::query()
        ->ofIssuePriority(IssuePriority::URGENT)
        ->get();

    expect($issuesOfPriority)
        ->toBeEmpty();
})->with([
    'another priority' => [IssuePriority::LOW],
    'no priority' => [null],
]);

test('unprioritised keeps an issue without a priority', function (): void {
    $unprioritisedIssue = Issue::factory()->create(['priority' => null]);

    $unprioritisedIssues = Issue::query()
        ->unprioritised()
        ->get();

    expect($unprioritisedIssues->sole()->is($unprioritisedIssue))
        ->toBeTrue();
});

test('unprioritised leaves out an issue with a priority', function (): void {
    Issue::factory()->create(['priority' => Assert::isInstanceOf(fake()->randomElement(IssuePriority::cases()), IssuePriority::class)]);

    $unprioritisedIssues = Issue::query()
        ->unprioritised()
        ->get();

    expect($unprioritisedIssues)
        ->toBeEmpty();
});

test('issue priority filter options count the issues per priority in display order, then those without one', function (): void {
    Issue::factory()
        ->count(2)
        ->create(['priority' => IssuePriority::HIGH]);
    Issue::factory()->create(['priority' => null]);

    $issuePriorityFilterOptions = Issue::query()->issuePriorityFilterOptions($this->application()->make(Translator::class));

    expect($issuePriorityFilterOptions->all())
        ->toEqual([
            new FilterOption('Urgent', 0, IssuePriorityFilter::issuePriorityRouteParameters(IssuePriority::URGENT), null),
            new FilterOption('High', 2, IssuePriorityFilter::issuePriorityRouteParameters(IssuePriority::HIGH), null),
            new FilterOption('Medium', 0, IssuePriorityFilter::issuePriorityRouteParameters(IssuePriority::MEDIUM), null),
            new FilterOption('Low', 0, IssuePriorityFilter::issuePriorityRouteParameters(IssuePriority::LOW), null),
            new FilterOption('No priority', 1, IssuePriorityFilter::unprioritisedRouteParameters(), null),
        ]);
});

test('of repository keeps an issue of the repository', function (): void {
    $repository = Repository::factory()->create();
    $issueOfRepository = Issue::factory()->create(['repository_id' => $repository->id]);

    $issuesOfRepository = Issue::query()
        ->ofRepository($repository)
        ->get();

    expect($issuesOfRepository->sole()->is($issueOfRepository))
        ->toBeTrue();
});

test('of repository leaves out an issue of another repository', function (): void {
    Issue::factory()->create(['repository_id' => Repository::factory()]);

    $issuesOfRepository = Issue::query()
        ->ofRepository(Repository::factory()->create())
        ->get();

    expect($issuesOfRepository)
        ->toBeEmpty();
});

test('of repository leaves out an issue without a repository', function (): void {
    Issue::factory()->create(['repository_id' => null]);

    $issuesOfRepository = Issue::query()
        ->ofRepository(Repository::factory()->create())
        ->get();

    expect($issuesOfRepository)
        ->toBeEmpty();
});

test('without repository keeps an issue not linked to a repository', function (): void {
    $issueWithoutRepository = Issue::factory()->create(['repository_id' => null]);

    $issuesWithoutRepository = Issue::query()
        ->withoutRepository()
        ->get();

    expect($issuesWithoutRepository->sole()->is($issueWithoutRepository))
        ->toBeTrue();
});

test('without repository leaves out an issue linked to a repository', function (): void {
    Issue::factory()->create(['repository_id' => Repository::factory()]);

    $issuesWithoutRepository = Issue::query()
        ->withoutRepository()
        ->get();

    expect($issuesWithoutRepository)
        ->toBeEmpty();
});

test('repository filter options count the issues without a repository, then those per repository by name', function (): void {
    $repository = Repository::factory()->create(['name' => 'beta']);
    $otherRepository = Repository::factory()->create(['name' => 'alpha']);
    Issue::factory()
        ->count(2)
        ->create(['repository_id' => $repository->id]);
    Issue::factory()->create(['repository_id' => $otherRepository->id]);
    Issue::factory()->create(['repository_id' => null]);

    $repositoryFilterOptions = Issue::query()->repositoryFilterOptions($this->application()->make(Translator::class));

    expect($repositoryFilterOptions->all())
        ->toEqual([
            new FilterOption('No repository', 1, LinkedRepositoryFilter::withoutRepositoryRouteParameters(), null),
            new FilterOption('alpha', 1, LinkedRepositoryFilter::repositoryRouteParameters($otherRepository), null),
            new FilterOption('beta', 2, LinkedRepositoryFilter::repositoryRouteParameters($repository), null),
        ]);
});

test('repository filter options leave out without repository and the repositories without issues', function (): void {
    $repository = Repository::factory()->create();
    Issue::factory()->create(['repository_id' => $repository->id]);
    Repository::factory()->create();

    $repositoryFilterOptions = Issue::query()->repositoryFilterOptions($this->application()->make(Translator::class));

    expect($repositoryFilterOptions->all())
        ->toEqual([
            new FilterOption($repository->name, 1, LinkedRepositoryFilter::repositoryRouteParameters($repository), null),
        ]);
});
