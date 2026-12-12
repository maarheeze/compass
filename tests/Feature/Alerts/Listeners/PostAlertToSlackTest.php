<?php

declare(strict_types=1);

use Illuminate\Contracts\Config\Repository as ConfigurationRepository;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Testing\Fakes\NotificationFake;
use Maarheeze\Compass\Alerts\AlertLevel;
use Maarheeze\Compass\Alerts\AlertType;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Alerts\Events\AlertOpened;
use Maarheeze\Compass\Alerts\Listeners\PostAlertToSlack;
use Maarheeze\Compass\Alerts\Notifications\AlertOpenedSlackNotification;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\SiteEndpoint;

test('handle posts an alert at or above the configured level to the webhook url', function (): void {
    $notificationFake = new NotificationFake();
    $this->application()->instance(Dispatcher::class, $notificationFake);
    $slackWebhookUrl = fake()->url();
    $this->application()
        ->make(ConfigurationRepository::class)
        ->set('compass.slack', ['webhook_url' => $slackWebhookUrl, 'alert_level' => AlertLevel::WARNING->value]);
    $siteEndpoint = SiteEndpoint::factory()->create();
    $alert = Alert::factory()
        ->siteEndpointDown()
        ->for($siteEndpoint, 'subject')
        ->create();
    $subjectName = sprintf('%s%s', $siteEndpoint->siteReport->site->name, $siteEndpoint->path->toString());

    $postAlertToSlack = $this->application()->make(PostAlertToSlack::class);
    $postAlertToSlack->handle(new AlertOpened($alert));

    $notificationFake->assertSentOnDemand(
        AlertOpenedSlackNotification::class,
        static function (AlertOpenedSlackNotification $alertOpenedSlackNotification, array $channels, AnonymousNotifiable $anonymousNotifiable) use ($alert, $slackWebhookUrl, $subjectName): bool {
            return $anonymousNotifiable->routes === ['slack' => $slackWebhookUrl]
                && $alertOpenedSlackNotification->alertLevel === AlertLevel::CRITICAL
                && $alertOpenedSlackNotification->alertLevelLabel === 'Critical'
                && $alertOpenedSlackNotification->alertOpenedSubject === sprintf('Endpoint down on %s', $subjectName)
                && $alertOpenedSlackNotification->alertUrl === route(RouteName::ALERT, $alert);
        },
    );
});

test('handle does not post an alert below the configured level', function (): void {
    $notificationFake = new NotificationFake();
    $this->application()->instance(Dispatcher::class, $notificationFake);
    $this->application()
        ->make(ConfigurationRepository::class)
        ->set('compass.slack', ['webhook_url' => fake()->url(), 'alert_level' => AlertLevel::CRITICAL->value]);
    $alertType = $this->application()
        ->make(AlertTypes::class)
        ->alertTypes()
        ->reject(static function (AlertType $alertType): bool {
            return $alertType->level() === AlertLevel::CRITICAL;
        })
        ->random();
    $alert = Alert::factory()->create(['alert_type_identifier' => $alertType->identifier()]);

    $postAlertToSlack = $this->application()->make(PostAlertToSlack::class);
    $postAlertToSlack->handle(new AlertOpened($alert));

    $notificationFake->assertSentOnDemandTimes(AlertOpenedSlackNotification::class, 0);
});
