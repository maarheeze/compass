<?php

declare(strict_types=1);

use Maarheeze\Compass\View\BadgeType;
use Maarheeze\Compass\View\Components\Badge;
use Webmozart\Assert\Assert;

test('badge type is the badge type the type names', function (): void {
    $badgeType = Assert::isInstanceOf(fake()->randomElement(BadgeType::cases()), BadgeType::class);

    $badge = $this->application()->make(Badge::class, ['type' => $badgeType->value]);

    expect($badge->badgeType)
        ->toBe($badgeType);
});

test('badge refuses a type that names no badge type', function (): void {
    $this->application()->make(Badge::class, ['type' => fake()->word()]);
})->throws(ValueError::class);

test('render renders the badge view', function (): void {
    $badge = $this->application()->make(Badge::class, ['type' => Assert::isInstanceOf(fake()->randomElement(BadgeType::cases()), BadgeType::class)->value]);

    expect($badge->render()->name())
        ->toBe('compass::components.badge');
});
