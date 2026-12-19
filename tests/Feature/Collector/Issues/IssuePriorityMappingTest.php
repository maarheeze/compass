<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\Issues\IssuePriority;
use Maarheeze\Compass\Collector\Issues\IssuePriorityMapping;
use Maarheeze\Compass\Collector\SourceConfig;
use Webmozart\Assert\Assert;

test('issue priority is the compass priority the issue priorities of the source map the option of their field onto', function (): void {
    $issueFieldName = fake()->word();
    $optionName = fake()->word();
    $issuePriority = Assert::isInstanceOf(fake()->randomElement(IssuePriority::cases()), IssuePriority::class);
    $issuePriorityMapping = new IssuePriorityMapping(new SourceConfig(fake()->slug(), [
        'issue_priorities' => [
            'field' => $issueFieldName,
            'options' => [$optionName => $issuePriority],
        ],
    ]));

    $mappedIssuePriority = $issuePriorityMapping->issuePriority($issueFieldName, $optionName);

    expect($mappedIssuePriority)
        ->toBe($issuePriority);
});

test('issue priority is null for an option of another field', function (): void {
    $optionName = fake()->word();
    $issuePriorityMapping = new IssuePriorityMapping(new SourceConfig(fake()->slug(), [
        'issue_priorities' => [
            'field' => fake()->unique()->word(),
            'options' => [$optionName => Assert::isInstanceOf(fake()->randomElement(IssuePriority::cases()), IssuePriority::class)],
        ],
    ]));

    $mappedIssuePriority = $issuePriorityMapping->issuePriority(fake()->unique()->word(), $optionName);

    expect($mappedIssuePriority)
        ->toBeNull();
});

test('issue priority is null for an option the issue priorities of the source do not map', function (): void {
    $issueFieldName = fake()->word();
    $issuePriorityMapping = new IssuePriorityMapping(new SourceConfig(fake()->slug(), [
        'issue_priorities' => [
            'field' => $issueFieldName,
            'options' => [fake()->unique()->word() => Assert::isInstanceOf(fake()->randomElement(IssuePriority::cases()), IssuePriority::class)],
        ],
    ]));

    $mappedIssuePriority = $issuePriorityMapping->issuePriority($issueFieldName, fake()->unique()->word());

    expect($mappedIssuePriority)
        ->toBeNull();
});

test('issue priority is null for every option of a source without issue priorities', function (): void {
    $issuePriorityMapping = new IssuePriorityMapping(new SourceConfig(fake()->slug(), []));

    $mappedIssuePriority = $issuePriorityMapping->issuePriority(fake()->word(), fake()->word());

    expect($mappedIssuePriority)
        ->toBeNull();
});

test('issue priority mapping refuses issue priorities without a field', function (): void {
    new IssuePriorityMapping(new SourceConfig(fake()->slug(), [
        'issue_priorities' => [
            'options' => [fake()->word() => Assert::isInstanceOf(fake()->randomElement(IssuePriority::cases()), IssuePriority::class)],
        ],
    ]));
})->throws(InvalidArgumentException::class);

test('issue priority mapping refuses issue priorities without options', function (): void {
    new IssuePriorityMapping(new SourceConfig(fake()->slug(), [
        'issue_priorities' => [
            'field' => fake()->word(),
        ],
    ]));
})->throws(InvalidArgumentException::class);

test('issue priority mapping refuses a value that is not an issue priority', function (): void {
    new IssuePriorityMapping(new SourceConfig(fake()->slug(), [
        'issue_priorities' => [
            'field' => fake()->word(),
            'options' => [fake()->word() => fake()->word()],
        ],
    ]));
})->throws(InvalidArgumentException::class);
