<?php

declare(strict_types=1);

use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Alerts\NotificationChannel;
use Maarheeze\Compass\Alerts\NotificationSubscriptionReplacer;
use Maarheeze\Compass\Collections\NotificationSubscriptionCollection;
use Maarheeze\Compass\Models\NotificationSubscription;
use Maarheeze\Compass\Models\User;
use Webmozart\Assert\Assert;

test('replace stores the notification subscriptions of the user', function (): void {
    $user = User::factory()->create();
    $alertTypeIdentifier = $this->application()
        ->make(AlertTypes::class)
        ->alertTypes()
        ->random()
        ->identifier();
    $notificationChannel = Assert::isInstanceOf(fake()->randomElement(NotificationChannel::cases()), NotificationChannel::class);

    $notificationSubscriptionReplacer = $this->application()->make(NotificationSubscriptionReplacer::class);
    $notificationSubscriptionReplacer->replace($user, new NotificationSubscriptionCollection([
        new NotificationSubscription([
            'alert_type_identifier' => $alertTypeIdentifier,
            'channel' => $notificationChannel,
        ]),
    ]));

    $this->assertDatabaseHas(NotificationSubscription::class, [
        'user_id' => $user->id,
        'alert_type_identifier' => $alertTypeIdentifier,
        'channel' => $notificationChannel,
    ]);
});

test('replace removes the previous notification subscriptions of the user', function (): void {
    $user = User::factory()->create();
    $previousNotificationSubscription = NotificationSubscription::factory()
        ->for($user)
        ->create();

    $notificationSubscriptionReplacer = $this->application()->make(NotificationSubscriptionReplacer::class);
    $notificationSubscriptionReplacer->replace($user, new NotificationSubscriptionCollection());

    $this->assertModelMissing($previousNotificationSubscription);
});

test('replace keeps a subscription of the user to an alert type that is not registered', function (): void {
    $user = User::factory()->create();
    $unregisteredNotificationSubscription = NotificationSubscription::factory()
        ->for($user)
        ->create(['alert_type_identifier' => fake()->slug()]);

    $notificationSubscriptionReplacer = $this->application()->make(NotificationSubscriptionReplacer::class);
    $notificationSubscriptionReplacer->replace($user, new NotificationSubscriptionCollection());

    $this->assertModelExists($unregisteredNotificationSubscription);
});

test('replace keeps the notification subscriptions of other users', function (): void {
    $otherNotificationSubscription = NotificationSubscription::factory()->create();

    $notificationSubscriptionReplacer = $this->application()->make(NotificationSubscriptionReplacer::class);
    $notificationSubscriptionReplacer->replace(User::factory()->create(), new NotificationSubscriptionCollection());

    $this->assertModelExists($otherNotificationSubscription);
});
