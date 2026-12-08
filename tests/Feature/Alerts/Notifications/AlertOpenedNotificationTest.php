<?php

declare(strict_types=1);

use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\AlertType;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Alerts\Notifications\AlertOpenedNotification;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\NotificationSubscription;
use Maarheeze\Compass\Models\User;

test('via is the channels the user subscribed to for the level of the alert', function (): void {
    $alert = Alert::factory()->create();
    $alertType = $this->application()
        ->make(AlertTypes::class)
        ->alertType($alert->alert_type_identifier);
    $notificationSubscription = NotificationSubscription::factory()->create(['level' => $alertType->level()]);

    $alertOpenedNotification = new AlertOpenedNotification($alert, $alertType);
    $channels = $alertOpenedNotification->via($notificationSubscription->user);

    expect($channels)
        ->toBe([$notificationSubscription->channel->value]);
});

test('via leaves out the channels the user subscribed to for a higher level', function (): void {
    $alertType = $this->application()
        ->make(AlertTypes::class)
        ->alertTypes()
        ->reject(static function (AlertType $alertType): bool {
            return $alertType->level() === AlertLevel::CRITICAL;
        })
        ->random();
    $alert = Alert::factory()->create(['alert_type_identifier' => $alertType->identifier()]);
    $notificationSubscription = NotificationSubscription::factory()->create(['level' => AlertLevel::CRITICAL]);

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
