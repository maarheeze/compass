<?php

declare(strict_types=1);

use Maarheeze\Compass\View\BadgeType;
use Maarheeze\Compass\View\Components\Badge;

test('badge type is the badge type the type names', function (): void {
    $badgeType = fake()->randomElement(BadgeType::cases());

    $badge = $this->app->make(Badge::class, ['type' => $badgeType->value]);

    expect($badge->badgeType)
        ->toBe($badgeType);
});

test('badge refuses a type that names no badge type', function (): void {
    $this->app->make(Badge::class, ['type' => fake()->word()]);
})->throws(ValueError::class);

test('render renders the badge view', function (): void {
    $badge = $this->app->make(Badge::class, ['type' => fake()->randomElement(BadgeType::cases())->value]);

    expect($badge->render()->name())
        ->toBe('compass::components.badge');
});
