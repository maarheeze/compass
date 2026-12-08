<?php

declare(strict_types=1);

use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\NotificationChannel;
use Maarheeze\Compass\Alerts\NotificationSubscriptionReplacer;
use Maarheeze\Compass\Collections\NotificationSubscriptionCollection;
use Maarheeze\Compass\Models\NotificationSubscription;
use Maarheeze\Compass\Models\User;
use Webmozart\Assert\Assert;

test('replace stores the notification subscriptions of the user', function (): void {
    $user = User::factory()->create();
    $alertLevel = Assert::isInstanceOf(fake()->randomElement(AlertLevel::cases()), AlertLevel::class);
    $notificationChannel = Assert::isInstanceOf(fake()->randomElement(NotificationChannel::cases()), NotificationChannel::class);

    $notificationSubscriptionReplacer = $this->application()->make(NotificationSubscriptionReplacer::class);
    $notificationSubscriptionReplacer->replace($user, new NotificationSubscriptionCollection([
        new NotificationSubscription([
            'channel' => $notificationChannel,
            'level' => $alertLevel,
        ]),
    ]));

    $this->assertDatabaseHas(NotificationSubscription::class, [
        'user_id' => $user->id,
        'channel' => $notificationChannel,
        'level' => $alertLevel,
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

test('replace keeps the notification subscriptions of other users', function (): void {
    $otherNotificationSubscription = NotificationSubscription::factory()->create();

    $notificationSubscriptionReplacer = $this->application()->make(NotificationSubscriptionReplacer::class);
    $notificationSubscriptionReplacer->replace(User::factory()->create(), new NotificationSubscriptionCollection());

    $this->assertModelExists($otherNotificationSubscription);
});
