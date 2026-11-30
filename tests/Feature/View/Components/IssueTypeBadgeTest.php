<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\Issues\IssueType;
use Maarheeze\Compass\View\BadgeType;
use Maarheeze\Compass\View\Components\IssueTypeBadge;
use Webmozart\Assert\Assert;

test('badge type follows the issue type', function (IssueType $issueType, BadgeType $badgeType): void {
    $issueTypeBadge = $this->application()->make(IssueTypeBadge::class, ['issueType' => $issueType]);

    expect($issueTypeBadge->badgeType)
        ->toBe($badgeType);
})->with([
    'bug' => [IssueType::BUG, BadgeType::DANGER],
    'feature' => [IssueType::FEATURE, BadgeType::INFO],
    'task' => [IssueType::TASK, BadgeType::WARNING],
]);

test('render renders the issue type badge view', function (): void {
    $issueTypeBadge = $this->application()->make(IssueTypeBadge::class, [
        'issueType' => Assert::isInstanceOf(fake()->randomElement(IssueType::cases()), IssueType::class),
    ]);

    expect($issueTypeBadge->render()->name())
        ->toBe('compass::components.issue-type-badge');
});
