<?php

declare(strict_types=1);

use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\AlertType;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Collections\NotificationSubscriptionCollection;
use Maarheeze\Compass\Models\NotificationSubscription;
use Maarheeze\Compass\View\Components\NotificationChannelCheckbox;

test('is chosen is true with a subscription for the level of the alert type and the channel', function (): void {
    $alertType = $this->application()
        ->make(AlertTypes::class)
        ->alertTypes()
        ->random();
    $notificationSubscription = NotificationSubscription::factory()->create(['level' => $alertType->level()]);

    $notificationChannelCheckbox = $this->application()->make(NotificationChannelCheckbox::class, [
        'alertType' => $alertType,
        'notificationChannel' => $notificationSubscription->channel,
        'notificationSubscriptions' => new NotificationSubscriptionCollection([$notificationSubscription]),
    ]);

    expect($notificationChannelCheckbox->isChosen)
        ->toBeTrue();
});

test('is chosen is false with a subscription for another level only', function (): void {
    $alertType = $this->application()
        ->make(AlertTypes::class)
        ->alertTypes()
        ->reject(static function (AlertType $alertType): bool {
            return $alertType->level() === AlertLevel::CRITICAL;
        })
        ->random();
    $notificationSubscription = NotificationSubscription::factory()->create(['level' => AlertLevel::CRITICAL]);

    $notificationChannelCheckbox = $this->application()->make(NotificationChannelCheckbox::class, [
        'alertType' => $alertType,
        'notificationChannel' => $notificationSubscription->channel,
        'notificationSubscriptions' => new NotificationSubscriptionCollection([$notificationSubscription]),
    ]);

    expect($notificationChannelCheckbox->isChosen)
        ->toBeFalse();
});
