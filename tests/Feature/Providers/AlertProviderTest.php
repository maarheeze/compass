<?php

declare(strict_types=1);

use Illuminate\Contracts\Config\Repository as ConfigurationRepository;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Events\Dispatcher;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Alerts\Events\AlertOpened;
use Maarheeze\Compass\Alerts\Listeners\PostAlertToSlack;
use Maarheeze\Compass\Providers\AlertProvider;

test('every registered alert type has a translation', function (): void {
    $alertTypes = $this->application()->make(AlertTypes::class);
    $translator = $this->application()->make(Translator::class);

    $identifiersWithoutTranslation = array_filter(
        $alertTypes->identifiers(),
        static function (string $identifier) use ($alertTypes, $translator): bool {
            return !$translator->has($alertTypes->alertType($identifier)->translationKey());
        },
    );

    expect($identifiersWithoutTranslation)
        ->toBeEmpty();
});

test('an opened alert is not posted to slack while slack is not configured', function (): void {
    $events = $this->application()->make(Dispatcher::class);

    $alertOpenedListeners = $events->getRawListeners()[AlertOpened::class];

    expect($alertOpenedListeners)
        ->not->toContain(PostAlertToSlack::class);
});

test('an opened alert is posted to slack while slack is configured', function (): void {
    $configuration = $this->application()->make(ConfigurationRepository::class);
    $configuration->set('compass.slack.webhook_url', fake()->url());
    $configuration->set('compass.slack.alert_level', fake()->randomElement(['critical', 'notice', 'warning']));
    $events = new Dispatcher($this->application());

    $alertProvider = new AlertProvider($this->application());
    $alertProvider->boot(new AlertTypes(), $configuration, $events);

    expect($events->getRawListeners()[AlertOpened::class])
        ->toContain(PostAlertToSlack::class);
});
