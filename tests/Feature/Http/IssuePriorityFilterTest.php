<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Support\Collection;
use Maarheeze\Compass\Collections\FilterOptionCollection;
use Maarheeze\Compass\Collector\Issues\IssuePriority;
use Maarheeze\Compass\Http\IssuePriorityFilter;
use Maarheeze\Compass\Models\Issue;
use Webmozart\Assert\Assert;

test('issue priorities filter is filtered on the priority or on unprioritised', function (): void {
    $issuePrioritiesFilter = IssuePriorityFilter::issuePrioritiesFilter(
        new FilterOptionCollection(),
        $this->application()->make(Translator::class),
    );

    expect($issuePrioritiesFilter->parameterNames)
        ->toBe([IssuePriorityFilter::PRIORITY_PARAMETER, IssuePriorityFilter::UNPRIORITISED_PARAMETER]);
});

test('issue priorities filter holds the issue priority filter options', function (): void {
    $issuePriorityFilterOptions = new FilterOptionCollection();

    $issuePrioritiesFilter = IssuePriorityFilter::issuePrioritiesFilter($issuePriorityFilterOptions, $this->application()->make(Translator::class));

    expect($issuePrioritiesFilter->options)
        ->toBe($issuePriorityFilterOptions);
});

test('issue priority route parameters select the priority', function (): void {
    $issuePriority = Assert::isInstanceOf(fake()->randomElement(IssuePriority::cases()), IssuePriority::class);

    $issuePriorityRouteParameters = IssuePriorityFilter::issuePriorityRouteParameters($issuePriority);

    expect($issuePriorityRouteParameters)
        ->toBe([IssuePriorityFilter::PRIORITY_PARAMETER => $issuePriority->value]);
});

test('unprioritised route parameters select unprioritised', function (): void {
    $unprioritisedRouteParameters = IssuePriorityFilter::unprioritisedRouteParameters();

    expect($unprioritisedRouteParameters)
        ->toBe([IssuePriorityFilter::UNPRIORITISED_PARAMETER => IssuePriorityFilter::UNPRIORITISED_VALUE]);
});

test('issues of every priority are all the issues', function (): void {
    $issues = Issue::factory()
        ->count(2)
        ->create();
    $issuePriorityFilter = IssuePriorityFilter::everyPriority();

    $filteredIssues = $issuePriorityFilter->issues(Issue::query())->get();

    expect($filteredIssues->modelKeys())
        ->toEqualCanonicalizing($issues->modelKeys());
});

test('issues of an issue priority are the issues of that priority', function (): void {
    [$issuePriority, $otherIssuePriority] = new Collection(IssuePriority::cases())->random(2)->all();
    $issueOfPriority = Issue::factory()->create(['priority' => $issuePriority]);
    Issue::factory()->create(['priority' => fake()->randomElement([$otherIssuePriority, null])]);
    $issuePriorityFilter = IssuePriorityFilter::ofIssuePriority($issuePriority);

    $filteredIssues = $issuePriorityFilter->issues(Issue::query())->get();

    expect($filteredIssues->sole()->is($issueOfPriority))
        ->toBeTrue();
});

test('issues unprioritised are the issues without a priority', function (): void {
    $unprioritisedIssue = Issue::factory()->create(['priority' => null]);
    Issue::factory()->create(['priority' => Assert::isInstanceOf(fake()->randomElement(IssuePriority::cases()), IssuePriority::class)]);
    $issuePriorityFilter = IssuePriorityFilter::unprioritised();

    $filteredIssues = $issuePriorityFilter->issues(Issue::query())->get();

    expect($filteredIssues->sole()->is($unprioritisedIssue))
        ->toBeTrue();
});
