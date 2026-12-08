<?php

declare(strict_types=1);

use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\NotificationChannel;
use Maarheeze\Compass\Collections\NotificationSubscriptionCollection;
use Maarheeze\Compass\Models\NotificationSubscription;
use Maarheeze\Compass\View\Components\NotificationLevelRadio;
use Webmozart\Assert\Assert;

test('is chosen is true for the level of the subscription on the channel', function (): void {
    $notificationSubscription = NotificationSubscription::factory()->create();

    $notificationLevelRadio = $this->application()->make(NotificationLevelRadio::class, [
        'notificationChannel' => $notificationSubscription->channel,
        'alertLevel' => $notificationSubscription->level,
        'notificationSubscriptions' => new NotificationSubscriptionCollection([$notificationSubscription]),
    ]);

    expect($notificationLevelRadio->isChosen)
        ->toBeTrue();
});

test('is chosen is false for another level than the subscription on the channel', function (): void {
    [$alertLevel, $otherAlertLevel] = fake()->randomElements(AlertLevel::cases(), 2);
    $notificationSubscription = NotificationSubscription::factory()->create(['level' => $alertLevel]);

    $notificationLevelRadio = $this->application()->make(NotificationLevelRadio::class, [
        'notificationChannel' => $notificationSubscription->channel,
        'alertLevel' => $otherAlertLevel,
        'notificationSubscriptions' => new NotificationSubscriptionCollection([$notificationSubscription]),
    ]);

    expect($notificationLevelRadio->isChosen)
        ->toBeFalse();
});

test('is chosen is true for nothing without a subscription on the channel', function (): void {
    $notificationChannel = Assert::isInstanceOf(fake()->randomElement(NotificationChannel::cases()), NotificationChannel::class);

    $notificationLevelRadio = $this->application()->make(NotificationLevelRadio::class, [
        'notificationChannel' => $notificationChannel,
        'alertLevel' => null,
        'notificationSubscriptions' => new NotificationSubscriptionCollection(),
    ]);

    expect($notificationLevelRadio->isChosen)
        ->toBeTrue();
});

test('is chosen is false for nothing with a subscription on the channel', function (): void {
    $notificationSubscription = NotificationSubscription::factory()->create();

    $notificationLevelRadio = $this->application()->make(NotificationLevelRadio::class, [
        'notificationChannel' => $notificationSubscription->channel,
        'alertLevel' => null,
        'notificationSubscriptions' => new NotificationSubscriptionCollection([$notificationSubscription]),
    ]);

    expect($notificationLevelRadio->isChosen)
        ->toBeFalse();
});
