<?php

declare(strict_types=1);

use Illuminate\Notifications\AnonymousNotifiable;
use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\Notifications\AlertOpenedSlackNotification;

test('via is slack', function (): void {
    $alertOpenedSlackNotification = new AlertOpenedSlackNotification(
        fake()->randomElement(AlertLevel::cases()),
        fake()->word(),
        fake()->sentence(),
        fake()->url(),
    );

    $channels = $alertOpenedSlackNotification->via(new AnonymousNotifiable());

    expect($channels)
        ->toBe(['slack']);
});

test('to slack is one attachment titled with the alert on its subject, above its level and url', function (): void {
    $alertLevelLabel = fake()->word();
    $alertOpenedSubject = fake()->sentence();
    $alertUrl = fake()->url();
    $alertOpenedSlackNotification = new AlertOpenedSlackNotification(
        fake()->randomElement(AlertLevel::cases()),
        $alertLevelLabel,
        $alertOpenedSubject,
        $alertUrl,
    );

    $slackMessage = $alertOpenedSlackNotification->toSlack(new AnonymousNotifiable());

    expect($slackMessage->content)
        ->toBeNull()
        ->and($slackMessage->attachments)
        ->toHaveCount(1)
        ->and($slackMessage->attachments[0]->title)
        ->toBe($alertOpenedSubject)
        ->and($slackMessage->attachments[0]->fallback)
        ->toBe($alertOpenedSubject)
        ->and($slackMessage->attachments[0]->content)
        ->toBe(sprintf('%s · %s', $alertLevelLabel, $alertUrl));
});

test('to slack colours the attachment by the level of the alert', function (AlertLevel $alertLevel, ?string $color): void {
    $alertOpenedSlackNotification = new AlertOpenedSlackNotification(
        $alertLevel,
        fake()->word(),
        fake()->sentence(),
        fake()->url(),
    );

    $slackMessage = $alertOpenedSlackNotification->toSlack(new AnonymousNotifiable());

    expect($slackMessage->attachments[0]->color)
        ->toBe($color);
})->with([
    'critical' => [AlertLevel::CRITICAL, 'danger'],
    'notice' => [AlertLevel::NOTICE, null],
    'warning' => [AlertLevel::WARNING, 'warning'],
]);
