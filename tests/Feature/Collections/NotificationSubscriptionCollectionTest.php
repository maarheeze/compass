<?php

declare(strict_types=1);

use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\NotificationChannel;
use Maarheeze\Compass\Collections\NotificationSubscriptionCollection;
use Maarheeze\Compass\Models\NotificationSubscription;
use Webmozart\Assert\Assert;

test('alert level is the level of the subscription on the channel', function (): void {
    $notificationSubscription = NotificationSubscription::factory()->create();
    $notificationSubscriptions = new NotificationSubscriptionCollection([$notificationSubscription]);

    $alertLevel = $notificationSubscriptions->alertLevel($notificationSubscription->channel);

    expect($alertLevel)
        ->toBe($notificationSubscription->level);
});

test('alert level is null without a subscription on the channel', function (): void {
    $notificationChannel = Assert::isInstanceOf(fake()->randomElement(NotificationChannel::cases()), NotificationChannel::class);
    $notificationSubscriptions = new NotificationSubscriptionCollection();

    $alertLevel = $notificationSubscriptions->alertLevel($notificationChannel);

    expect($alertLevel)
        ->toBeNull();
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
