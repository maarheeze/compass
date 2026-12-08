<?php

declare(strict_types=1);

use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Collections\NotificationSubscriptionCollection;
use Maarheeze\Compass\Models\NotificationSubscription;
use Webmozart\Assert\Assert;

test('has subscription is true for the level and channel of a subscription', function (): void {
    $notificationSubscription = NotificationSubscription::factory()->create();
    $notificationSubscriptions = new NotificationSubscriptionCollection([$notificationSubscription]);

    $hasSubscription = $notificationSubscriptions->hasSubscription(
        $notificationSubscription->level,
        $notificationSubscription->channel,
    );

    expect($hasSubscription)
        ->toBeTrue();
});

test('has subscription is false for another level', function (): void {
    [$alertLevel, $otherAlertLevel] = fake()->randomElements(AlertLevel::cases(), 2);
    $notificationSubscription = NotificationSubscription::factory()->create(['level' => $alertLevel]);
    $notificationSubscriptions = new NotificationSubscriptionCollection([$notificationSubscription]);

    $hasSubscription = $notificationSubscriptions->hasSubscription(
        Assert::isInstanceOf($otherAlertLevel, AlertLevel::class),
        $notificationSubscription->channel,
    );

    expect($hasSubscription)
        ->toBeFalse();
});

test('notification channels are the channels of the subscriptions to the level or a lower one', function (): void {
    $notificationSubscription = NotificationSubscription::factory()->create(['level' => AlertLevel::WARNING]);
    $notificationSubscriptions = new NotificationSubscriptionCollection([$notificationSubscription]);

    $notificationChannels = $notificationSubscriptions->notificationChannels(AlertLevel::CRITICAL);

    expect($notificationChannels)
        ->toBe([$notificationSubscription->channel]);
});

test('notification channels leave out the subscriptions to a higher level', function (): void {
    $notificationSubscriptions = new NotificationSubscriptionCollection([
        NotificationSubscription::factory()->create(['level' => AlertLevel::CRITICAL]),
    ]);

    $notificationChannels = $notificationSubscriptions->notificationChannels(AlertLevel::WARNING);

    expect($notificationChannels)
        ->toBeEmpty();
});
