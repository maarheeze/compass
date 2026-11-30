<?php

declare(strict_types=1);

use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\View\Components\ClientSiteSettingsForm;

test('update url updates the client settings of the site and source', function (): void {
    $site = Site::factory()->create();
    $source = fake()->slug();

    $clientSiteSettingsForm = $this->application()->make(ClientSiteSettingsForm::class, [
        'site' => $site,
        'source' => $source,
        'path' => null,
    ]);

    expect($clientSiteSettingsForm->updateUrl)
        ->toBe(route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, [$site, $source]));
});

test('cancel url is the site', function (): void {
    $site = Site::factory()->create();

    $clientSiteSettingsForm = $this->application()->make(ClientSiteSettingsForm::class, [
        'site' => $site,
        'source' => fake()->slug(),
        'path' => null,
    ]);

    expect($clientSiteSettingsForm->cancelUrl)
        ->toBe(route(RouteName::SITE, $site));
});

test('render renders the client site settings form view', function (): void {
    $clientSiteSettingsForm = $this->application()->make(ClientSiteSettingsForm::class, [
        'site' => Site::factory()->create(),
        'source' => fake()->slug(),
        'path' => null,
    ]);

    expect($clientSiteSettingsForm->render()->name())
        ->toBe('compass::components.client-site-settings-form');
});
