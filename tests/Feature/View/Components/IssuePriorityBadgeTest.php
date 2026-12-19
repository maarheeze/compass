<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\Issues\IssuePriority;
use Maarheeze\Compass\View\BadgeType;
use Maarheeze\Compass\View\Components\IssuePriorityBadge;
use Webmozart\Assert\Assert;

test('badge type follows the issue priority', function (IssuePriority $issuePriority, BadgeType $badgeType): void {
    $issuePriorityBadge = $this->application()->make(IssuePriorityBadge::class, ['issuePriority' => $issuePriority]);

    expect($issuePriorityBadge->badgeType)
        ->toBe($badgeType);
})->with([
    'urgent' => [IssuePriority::URGENT, BadgeType::DANGER],
    'high' => [IssuePriority::HIGH, BadgeType::WARNING],
    'medium' => [IssuePriority::MEDIUM, BadgeType::INFO],
    'low' => [IssuePriority::LOW, BadgeType::NEUTRAL],
]);

test('render renders the issue priority badge view', function (): void {
    $issuePriorityBadge = $this->application()->make(IssuePriorityBadge::class, [
        'issuePriority' => Assert::isInstanceOf(fake()->randomElement(IssuePriority::cases()), IssuePriority::class),
    ]);

    expect($issuePriorityBadge->render()->name())
        ->toBe('compass::components.issue-priority-badge');
});
