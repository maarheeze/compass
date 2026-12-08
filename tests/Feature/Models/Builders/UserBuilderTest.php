<?php

declare(strict_types=1);

use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Models\NotificationSubscription;
use Maarheeze\Compass\Models\User;
use Webmozart\Assert\Assert;

test('subscribed to keeps a user subscribed to the level', function (): void {
    $notificationSubscription = NotificationSubscription::factory()->create();

    $usersSubscribedToAlertLevel = User::query()
        ->subscribedTo($notificationSubscription->level)
        ->get();

    expect($usersSubscribedToAlertLevel->sole()->is($notificationSubscription->user))
        ->toBeTrue();
});

test('subscribed to keeps a user subscribed to a lower level', function (): void {
    $notificationSubscription = NotificationSubscription::factory()->create(['level' => AlertLevel::NOTICE]);

    $usersSubscribedToAlertLevel = User::query()
        ->subscribedTo(AlertLevel::CRITICAL)
        ->get();

    expect($usersSubscribedToAlertLevel->sole()->is($notificationSubscription->user))
        ->toBeTrue();
});

test('subscribed to leaves out a user subscribed to a higher level only', function (): void {
    NotificationSubscription::factory()->create(['level' => AlertLevel::CRITICAL]);

    $usersSubscribedToAlertLevel = User::query()
        ->subscribedTo(AlertLevel::WARNING)
        ->get();

    expect($usersSubscribedToAlertLevel)
        ->toBeEmpty();
});

test('subscribed to leaves out a user without subscriptions', function (): void {
    User::factory()->create();
    $alertLevel = Assert::isInstanceOf(fake()->randomElement(AlertLevel::cases()), AlertLevel::class);

    $usersSubscribedToAlertLevel = User::query()
        ->subscribedTo($alertLevel)
        ->get();

    expect($usersSubscribedToAlertLevel)
        ->toBeEmpty();
});
