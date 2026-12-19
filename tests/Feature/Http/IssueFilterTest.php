<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Support\Collection;
use Maarheeze\Compass\Collector\Issues\IssuePriority;
use Maarheeze\Compass\Collector\Issues\IssueType;
use Maarheeze\Compass\Http\Assignee;
use Maarheeze\Compass\Http\AssigneeFilter;
use Maarheeze\Compass\Http\IssueFilter;
use Maarheeze\Compass\Http\IssuePriorityFilter;
use Maarheeze\Compass\Http\IssueTypeFilter;
use Maarheeze\Compass\Models\Issue;
use Maarheeze\Compass\Models\IssueAssignee;
use Maarheeze\Compass\View\FilterOption;
use Webmozart\Assert\Assert;

test('issues without a filter are all the issues', function (): void {
    $issues = Issue::factory()
        ->count(2)
        ->create();
    $issueFilter = new IssueFilter(AssigneeFilter::everyone(), IssueTypeFilter::everyType(), IssuePriorityFilter::everyPriority());

    $filteredIssues = $issueFilter->issues(Issue::query())->get();

    expect($filteredIssues->modelKeys())
        ->toEqualCanonicalizing($issues->modelKeys());
});

test('issues on an assignee and a type are the issues of both', function (): void {
    [$issueType, $otherIssueType] = new Collection(IssueType::cases())->random(2)->all();
    $matchingIssue = Issue::factory()->create(['type' => $issueType]);
    $issueAssignee = IssueAssignee::factory()->create(['issue_id' => $matchingIssue->id]);
    $otherTypeIssue = Issue::factory()->create(['source' => $matchingIssue->source, 'type' => $otherIssueType]);
    IssueAssignee::factory()->create(['issue_id' => $otherTypeIssue->id, 'login' => $issueAssignee->login]);
    Issue::factory()->create(['type' => $issueType]);
    $issueFilter = new IssueFilter(
        AssigneeFilter::onAssignee(new Assignee($matchingIssue->source, $issueAssignee->login)),
        IssueTypeFilter::ofIssueType($issueType),
        IssuePriorityFilter::everyPriority(),
    );

    $filteredIssues = $issueFilter->issues(Issue::query())->get();

    expect($filteredIssues->sole()->is($matchingIssue))
        ->toBeTrue();
});

test('assignees filter counts only the issues of the chosen type', function (): void {
    [$issueType, $otherIssueType] = new Collection(IssueType::cases())->random(2)->all();
    $issue = Issue::factory()->create(['type' => $issueType]);
    $issueAssignee = IssueAssignee::factory()->create(['issue_id' => $issue->id]);
    $otherTypeIssue = Issue::factory()->create(['source' => $issue->source, 'type' => $otherIssueType]);
    IssueAssignee::factory()->create(['issue_id' => $otherTypeIssue->id, 'login' => $issueAssignee->login]);
    $issueFilter = new IssueFilter(AssigneeFilter::everyone(), IssueTypeFilter::ofIssueType($issueType), IssuePriorityFilter::everyPriority());

    $assigneesFilter = $issueFilter->assigneesFilter(
        Issue::query(),
        $this->application()->make(Translator::class),
    );

    $assigneeRouteParameters = new Assignee($issue->source, $issueAssignee->login)->routeParameters();
    $assigneeOption = $assigneesFilter->options->firstOrFail(static function (FilterOption $filterOption) use ($assigneeRouteParameters): bool {
        return $filterOption->queryParameters === $assigneeRouteParameters;
    });
    expect($assigneeOption->count)
        ->toBe(1);
});

test('assignees filter counts the issues of every assignee on a chosen assignee', function (): void {
    $issue = Issue::factory()->create();
    $issueAssignee = IssueAssignee::factory()->create(['issue_id' => $issue->id]);
    $issueFilter = new IssueFilter(
        AssigneeFilter::onAssignee(new Assignee(fake()->slug(), fake()->unique()->userName())),
        IssueTypeFilter::everyType(),
        IssuePriorityFilter::everyPriority(),
    );

    $assigneesFilter = $issueFilter->assigneesFilter(
        Issue::query(),
        $this->application()->make(Translator::class),
    );

    $assigneeRouteParameters = new Assignee($issue->source, $issueAssignee->login)->routeParameters();
    $assigneeOption = $assigneesFilter->options->firstOrFail(static function (FilterOption $filterOption) use ($assigneeRouteParameters): bool {
        return $filterOption->queryParameters === $assigneeRouteParameters;
    });
    expect($assigneeOption->count)
        ->toBe(1);
});

test('issue types filter counts only the issues of the chosen assignee', function (): void {
    $issueType = Assert::isInstanceOf(fake()->randomElement(IssueType::cases()), IssueType::class);
    $assignedIssue = Issue::factory()->create(['type' => $issueType]);
    $issueAssignee = IssueAssignee::factory()->create(['issue_id' => $assignedIssue->id]);
    Issue::factory()->create(['type' => $issueType]);
    $issueFilter = new IssueFilter(
        AssigneeFilter::onAssignee(new Assignee($assignedIssue->source, $issueAssignee->login)),
        IssueTypeFilter::everyType(),
        IssuePriorityFilter::everyPriority(),
    );

    $issueTypesFilter = $issueFilter->issueTypesFilter(
        Issue::query(),
        $this->application()->make(Translator::class),
    );

    $issueTypeOption = $issueTypesFilter->options->firstOrFail(static function (FilterOption $filterOption) use ($issueType): bool {
        return $filterOption->queryParameters === IssueTypeFilter::issueTypeRouteParameters($issueType);
    });
    expect($issueTypeOption->count)
        ->toBe(1);
});

test('issue types filter counts the issues of every type on a chosen type', function (): void {
    [$issueType, $otherIssueType] = new Collection(IssueType::cases())->random(2)->all();
    Issue::factory()->create(['type' => $otherIssueType]);
    $issueFilter = new IssueFilter(AssigneeFilter::everyone(), IssueTypeFilter::ofIssueType($issueType), IssuePriorityFilter::everyPriority());

    $issueTypesFilter = $issueFilter->issueTypesFilter(
        Issue::query(),
        $this->application()->make(Translator::class),
    );

    $otherIssueTypeOption = $issueTypesFilter->options->firstOrFail(static function (FilterOption $filterOption) use ($otherIssueType): bool {
        return $filterOption->queryParameters === IssueTypeFilter::issueTypeRouteParameters($otherIssueType);
    });
    expect($otherIssueTypeOption->count)
        ->toBe(1);
});

test('issues on a type and a priority are the issues of both', function (): void {
    [$issueType, $otherIssueType] = new Collection(IssueType::cases())->random(2)->all();
    [$issuePriority, $otherIssuePriority] = new Collection(IssuePriority::cases())->random(2)->all();
    $matchingIssue = Issue::factory()->create(['type' => $issueType, 'priority' => $issuePriority]);
    Issue::factory()->create(['type' => $issueType, 'priority' => $otherIssuePriority]);
    Issue::factory()->create(['type' => $otherIssueType, 'priority' => $issuePriority]);
    $issueFilter = new IssueFilter(
        AssigneeFilter::everyone(),
        IssueTypeFilter::ofIssueType($issueType),
        IssuePriorityFilter::ofIssuePriority($issuePriority),
    );

    $filteredIssues = $issueFilter->issues(Issue::query())->get();

    expect($filteredIssues->sole()->is($matchingIssue))
        ->toBeTrue();
});

test('assignees filter counts only the issues of the chosen priority', function (): void {
    [$issuePriority, $otherIssuePriority] = new Collection(IssuePriority::cases())->random(2)->all();
    $issue = Issue::factory()->create(['priority' => $issuePriority]);
    $issueAssignee = IssueAssignee::factory()->create(['issue_id' => $issue->id]);
    $otherPriorityIssue = Issue::factory()->create(['source' => $issue->source, 'priority' => $otherIssuePriority]);
    IssueAssignee::factory()->create(['issue_id' => $otherPriorityIssue->id, 'login' => $issueAssignee->login]);
    $issueFilter = new IssueFilter(
        AssigneeFilter::everyone(),
        IssueTypeFilter::everyType(),
        IssuePriorityFilter::ofIssuePriority($issuePriority),
    );

    $assigneesFilter = $issueFilter->assigneesFilter(
        Issue::query(),
        $this->application()->make(Translator::class),
    );

    $assigneeRouteParameters = new Assignee($issue->source, $issueAssignee->login)->routeParameters();
    $assigneeOption = $assigneesFilter->options->firstOrFail(static function (FilterOption $filterOption) use ($assigneeRouteParameters): bool {
        return $filterOption->queryParameters === $assigneeRouteParameters;
    });
    expect($assigneeOption->count)
        ->toBe(1);
});

test('issue types filter counts only the issues of the chosen priority', function (): void {
    $issueType = Assert::isInstanceOf(fake()->randomElement(IssueType::cases()), IssueType::class);
    [$issuePriority, $otherIssuePriority] = new Collection(IssuePriority::cases())->random(2)->all();
    Issue::factory()->create(['type' => $issueType, 'priority' => $issuePriority]);
    Issue::factory()->create(['type' => $issueType, 'priority' => $otherIssuePriority]);
    $issueFilter = new IssueFilter(
        AssigneeFilter::everyone(),
        IssueTypeFilter::everyType(),
        IssuePriorityFilter::ofIssuePriority($issuePriority),
    );

    $issueTypesFilter = $issueFilter->issueTypesFilter(
        Issue::query(),
        $this->application()->make(Translator::class),
    );

    $issueTypeOption = $issueTypesFilter->options->firstOrFail(static function (FilterOption $filterOption) use ($issueType): bool {
        return $filterOption->queryParameters === IssueTypeFilter::issueTypeRouteParameters($issueType);
    });
    expect($issueTypeOption->count)
        ->toBe(1);
});

test('issue priorities filter counts only the issues of the chosen assignee and type', function (): void {
    [$issueType, $otherIssueType] = new Collection(IssueType::cases())->random(2)->all();
    $issuePriority = Assert::isInstanceOf(fake()->randomElement(IssuePriority::cases()), IssuePriority::class);
    $matchingIssue = Issue::factory()->create(['type' => $issueType, 'priority' => $issuePriority]);
    $issueAssignee = IssueAssignee::factory()->create(['issue_id' => $matchingIssue->id]);
    $otherTypeIssue = Issue::factory()->create([
        'source' => $matchingIssue->source,
        'type' => $otherIssueType,
        'priority' => $issuePriority,
    ]);
    IssueAssignee::factory()->create(['issue_id' => $otherTypeIssue->id, 'login' => $issueAssignee->login]);
    Issue::factory()->create(['type' => $issueType, 'priority' => $issuePriority]);
    $issueFilter = new IssueFilter(
        AssigneeFilter::onAssignee(new Assignee($matchingIssue->source, $issueAssignee->login)),
        IssueTypeFilter::ofIssueType($issueType),
        IssuePriorityFilter::everyPriority(),
    );

    $issuePrioritiesFilter = $issueFilter->issuePrioritiesFilter(
        Issue::query(),
        $this->application()->make(Translator::class),
    );

    $issuePriorityOption = $issuePrioritiesFilter->options->firstOrFail(static function (FilterOption $filterOption) use ($issuePriority): bool {
        return $filterOption->queryParameters === IssuePriorityFilter::issuePriorityRouteParameters($issuePriority);
    });
    expect($issuePriorityOption->count)
        ->toBe(1);
});

test('issue priorities filter counts the issues of every priority on a chosen priority', function (): void {
    [$issuePriority, $otherIssuePriority] = new Collection(IssuePriority::cases())->random(2)->all();
    Issue::factory()->create(['priority' => $otherIssuePriority]);
    $issueFilter = new IssueFilter(
        AssigneeFilter::everyone(),
        IssueTypeFilter::everyType(),
        IssuePriorityFilter::ofIssuePriority($issuePriority),
    );

    $issuePrioritiesFilter = $issueFilter->issuePrioritiesFilter(
        Issue::query(),
        $this->application()->make(Translator::class),
    );

    $otherIssuePriorityOption = $issuePrioritiesFilter->options->firstOrFail(static function (FilterOption $filterOption) use ($otherIssuePriority): bool {
        return $filterOption->queryParameters === IssuePriorityFilter::issuePriorityRouteParameters($otherIssuePriority);
    });
    expect($otherIssuePriorityOption->count)
        ->toBe(1);
});
