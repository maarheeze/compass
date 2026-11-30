<?php

declare(strict_types=1);

use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Alerts\Notifications\AlertOpenedNotification;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\NotificationSubscription;
use Maarheeze\Compass\Models\User;

test('via is the channels the user subscribed to for the type of the alert', function (): void {
    $alert = Alert::factory()->create();
    $alertType = $this->application()
        ->make(AlertTypes::class)
        ->alertType($alert->alert_type_identifier);
    $notificationSubscription = NotificationSubscription::factory()->create([
        'alert_type_identifier' => $alert->alert_type_identifier,
    ]);

    $alertOpenedNotification = new AlertOpenedNotification($alert, $alertType);
    $channels = $alertOpenedNotification->via($notificationSubscription->user);

    expect($channels)
        ->toBe([$notificationSubscription->channel->value]);
});

test('via leaves out the channels the user subscribed to for another alert type', function (): void {
    $alertTypes = $this->application()->make(AlertTypes::class);
    [$alertType, $otherAlertType] = $alertTypes
        ->alertTypes()
        ->random(2)
        ->all();
    $alert = Alert::factory()->create(['alert_type_identifier' => $alertType->identifier()]);
    $notificationSubscription = NotificationSubscription::factory()->create([
        'alert_type_identifier' => $otherAlertType->identifier(),
    ]);

    $alertOpenedNotification = new AlertOpenedNotification($alert, $alertType);
    $channels = $alertOpenedNotification->via($notificationSubscription->user);

    expect($channels)
        ->toBeEmpty();
});

test('to mail is the mail of the alert to the email of the user', function (): void {
    $alert = Alert::factory()->create();
    $alertType = $this->application()
        ->make(AlertTypes::class)
        ->alertType($alert->alert_type_identifier);
    $user = User::factory()->create();

    $alertOpenedNotification = new AlertOpenedNotification($alert, $alertType);
    $alertOpenedMailable = $alertOpenedNotification->toMail($user);

    expect($alertOpenedMailable->alert->is($alert))
        ->toBeTrue()
        ->and($alertOpenedMailable->alertType)
        ->toBe($alertType)
        ->and($alertOpenedMailable->hasTo($user->email))
        ->toBeTrue();
});
