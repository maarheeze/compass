<?php

declare(strict_types=1);

use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Models\NotificationSubscription;
use Maarheeze\Compass\Models\User;

test('subscribed to keeps a user subscribed to the alert type', function (): void {
    $notificationSubscription = NotificationSubscription::factory()->create();
    $alertType = $this->application()
        ->make(AlertTypes::class)
        ->alertType($notificationSubscription->alert_type_identifier);

    $usersSubscribedToAlertType = User::query()
        ->subscribedTo($alertType)
        ->get();

    expect($usersSubscribedToAlertType->sole()->is($notificationSubscription->user))
        ->toBeTrue();
});

test('subscribed to leaves out a user subscribed to another alert type only', function (): void {
    $alertTypes = $this->application()->make(AlertTypes::class);
    [$alertType, $otherAlertType] = $alertTypes
        ->alertTypes()
        ->random(2)
        ->all();
    NotificationSubscription::factory()->create(['alert_type_identifier' => $otherAlertType->identifier()]);

    $usersSubscribedToAlertType = User::query()
        ->subscribedTo($alertType)
        ->get();

    expect($usersSubscribedToAlertType)
        ->toBeEmpty();
});

test('subscribed to leaves out a user without subscriptions', function (): void {
    User::factory()->create();
    $alertTypes = $this->application()->make(AlertTypes::class);
    $alertType = $alertTypes->alertTypes()->random();

    $usersSubscribedToAlertType = User::query()
        ->subscribedTo($alertType)
        ->get();

    expect($usersSubscribedToAlertType)
        ->toBeEmpty();
});
