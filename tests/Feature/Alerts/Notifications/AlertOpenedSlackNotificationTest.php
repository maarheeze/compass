<?php

declare(strict_types=1);

use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\SlackAttachment;
use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\Notifications\AlertOpenedSlackNotification;
use Webmozart\Assert\Assert;

test('via is slack', function (): void {
    $alertOpenedSlackNotification = new AlertOpenedSlackNotification(
        Assert::isInstanceOf(fake()->randomElement(AlertLevel::cases()), AlertLevel::class),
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
        Assert::isInstanceOf(fake()->randomElement(AlertLevel::cases()), AlertLevel::class),
        $alertLevelLabel,
        $alertOpenedSubject,
        $alertUrl,
    );

    $slackMessage = $alertOpenedSlackNotification->toSlack(new AnonymousNotifiable());
    $slackAttachment = Assert::isInstanceOf($slackMessage->attachments[0], SlackAttachment::class);

    expect($slackMessage->attachments)
        ->toHaveCount(1)
        ->and($slackAttachment->title)
        ->toBe($alertOpenedSubject)
        ->and($slackAttachment->fallback)
        ->toBe($alertOpenedSubject)
        ->and($slackAttachment->content)
        ->toBe(sprintf('%s · %s', $alertLevelLabel, $alertUrl));
});

test('to slack colours the attachment by the level of the alert', function (AlertLevel $alertLevel, string $color): void {
    $alertOpenedSlackNotification = new AlertOpenedSlackNotification(
        $alertLevel,
        fake()->word(),
        fake()->sentence(),
        fake()->url(),
    );

    $slackMessage = $alertOpenedSlackNotification->toSlack(new AnonymousNotifiable());
    $slackAttachment = Assert::isInstanceOf($slackMessage->attachments[0], SlackAttachment::class);

    expect($slackAttachment->color)
        ->toBe($color);
})->with([
    'critical' => [AlertLevel::CRITICAL, 'danger'],
    'notice' => [AlertLevel::NOTICE, '#dddddd'],
    'warning' => [AlertLevel::WARNING, 'warning'],
]);
