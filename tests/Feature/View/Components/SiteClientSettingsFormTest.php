<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\SiteReports\SiteClientSettingsCheck;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\View\Components\SiteClientSettingsForm;

test('update url updates the client settings of the site and source', function (): void {
    $site = Site::factory()->create();
    $source = fake()->slug();

    $siteClientSettingsForm = $this->application()->make(SiteClientSettingsForm::class, [
        'site' => $site,
        'source' => $source,
        'path' => null,
        'check' => fake()->randomElement(SiteClientSettingsCheck::cases()),
    ]);

    expect($siteClientSettingsForm->updateUrl)
        ->toBe(route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, [$site, $source]));
});

test('cancel url is the site', function (): void {
    $site = Site::factory()->create();

    $siteClientSettingsForm = $this->application()->make(SiteClientSettingsForm::class, [
        'site' => $site,
        'source' => fake()->slug(),
        'path' => null,
        'check' => fake()->randomElement(SiteClientSettingsCheck::cases()),
    ]);

    expect($siteClientSettingsForm->cancelUrl)
        ->toBe(route(RouteName::SITE, $site));
});

test('render renders the client site settings form view', function (): void {
    $siteClientSettingsForm = $this->application()->make(SiteClientSettingsForm::class, [
        'site' => Site::factory()->create(),
        'source' => fake()->slug(),
        'path' => null,
        'check' => fake()->randomElement(SiteClientSettingsCheck::cases()),
    ]);

    expect($siteClientSettingsForm->render()->name())
        ->toBe('compass::components.site-client-settings-form');
});
