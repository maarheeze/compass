<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Support\Collection;
use Maarheeze\Compass\Collector\Issues\IssueType;
use Maarheeze\Compass\Http\Assignee;
use Maarheeze\Compass\Http\AssigneeFilter;
use Maarheeze\Compass\Http\IssueFilter;
use Maarheeze\Compass\Http\IssueTypeFilter;
use Maarheeze\Compass\Http\IssueTypeOrder;
use Maarheeze\Compass\Models\Issue;
use Maarheeze\Compass\Models\IssueAssignee;
use Maarheeze\Compass\View\FilterOption;
use Webmozart\Assert\Assert;

test('issues without a filter are all the issues', function (): void {
    $issues = Issue::factory()
        ->count(2)
        ->create();
    $issueFilter = new IssueFilter(AssigneeFilter::everyone(), IssueTypeFilter::everyType());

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
    $issueFilter = new IssueFilter(AssigneeFilter::everyone(), IssueTypeFilter::ofIssueType($issueType));

    $assigneesFilter = $issueFilter->assigneesFilter(
        Issue::query(),
        $this->application()->make(IssueTypeOrder::class),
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
    );

    $assigneesFilter = $issueFilter->assigneesFilter(
        Issue::query(),
        $this->application()->make(IssueTypeOrder::class),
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
    );

    $issueTypesFilter = $issueFilter->issueTypesFilter(
        Issue::query(),
        $this->application()->make(IssueTypeOrder::class),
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
    $issueFilter = new IssueFilter(AssigneeFilter::everyone(), IssueTypeFilter::ofIssueType($issueType));

    $issueTypesFilter = $issueFilter->issueTypesFilter(
        Issue::query(),
        $this->application()->make(IssueTypeOrder::class),
        $this->application()->make(Translator::class),
    );

    $otherIssueTypeOption = $issueTypesFilter->options->firstOrFail(static function (FilterOption $filterOption) use ($otherIssueType): bool {
        return $filterOption->queryParameters === IssueTypeFilter::issueTypeRouteParameters($otherIssueType);
    });
    expect($otherIssueTypeOption->count)
        ->toBe(1);
});
