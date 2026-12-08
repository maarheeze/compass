<?php

declare(strict_types=1);

use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Support\Testing\Fakes\NotificationFake;
use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\AlertType;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Alerts\Events\AlertOpened;
use Maarheeze\Compass\Alerts\Listeners\SendAlertNotifications;
use Maarheeze\Compass\Alerts\Notifications\AlertOpenedNotification;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\NotificationSubscription;

test('handle notifies a user subscribed to the level of the opened alert', function (): void {
    $notificationFake = new NotificationFake();
    $this->application()->instance(Dispatcher::class, $notificationFake);
    $alert = Alert::factory()->create();
    $alertType = $this->application()
        ->make(AlertTypes::class)
        ->alertType($alert->alert_type_identifier);
    $notificationSubscription = NotificationSubscription::factory()->create(['level' => $alertType->level()]);

    $sendAlertNotifications = $this->application()->make(SendAlertNotifications::class);
    $sendAlertNotifications->handle(new AlertOpened($alert));

    $notificationFake->assertSentTo(
        $notificationSubscription->user,
        AlertOpenedNotification::class,
        static function (AlertOpenedNotification $alertOpenedNotification) use ($alert): bool {
            return $alertOpenedNotification->alert->is($alert)
                && $alertOpenedNotification->alertType->identifier() === $alert->alert_type_identifier;
        },
    );
});

test('handle does not notify a user subscribed to a higher level only', function (): void {
    $notificationFake = new NotificationFake();
    $this->application()->instance(Dispatcher::class, $notificationFake);
    $alertType = $this->application()
        ->make(AlertTypes::class)
        ->alertTypes()
        ->reject(static function (AlertType $alertType): bool {
            return $alertType->level() === AlertLevel::CRITICAL;
        })
        ->random();
    $alert = Alert::factory()->create(['alert_type_identifier' => $alertType->identifier()]);
    $notificationSubscription = NotificationSubscription::factory()->create(['level' => AlertLevel::CRITICAL]);

    $sendAlertNotifications = $this->application()->make(SendAlertNotifications::class);
    $sendAlertNotifications->handle(new AlertOpened($alert));

    $notificationFake->assertNotSentTo($notificationSubscription->user, AlertOpenedNotification::class);
});
