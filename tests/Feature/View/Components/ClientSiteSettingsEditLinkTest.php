<?php

declare(strict_types=1);

use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\View\Components\ClientSiteSettingsEditLink;

test('url edits the client settings of the site and source', function (): void {
    $site = Site::factory()->create();
    $source = fake()->slug();

    $clientSiteSettingsEditLink = $this->application()->make(ClientSiteSettingsEditLink::class, [
        'site' => $site,
        'source' => $source,
    ]);

    expect($clientSiteSettingsEditLink->url)
        ->toBe(route(RouteName::SITE_CLIENT_SETTINGS_EDIT, [$site, $source]));
});

test('render renders the client site settings edit link view', function (): void {
    $clientSiteSettingsEditLink = $this->application()->make(ClientSiteSettingsEditLink::class, [
        'site' => Site::factory()->create(),
        'source' => fake()->slug(),
    ]);

    expect($clientSiteSettingsEditLink->render()->name())
        ->toBe('compass::components.client-site-settings-edit-link');
});
