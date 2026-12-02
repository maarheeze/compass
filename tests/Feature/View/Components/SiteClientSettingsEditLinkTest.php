<?php

declare(strict_types=1);

use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\View\Components\SiteClientSettingsEditLink;

test('url edits the client settings of the site and source', function (): void {
    $site = Site::factory()->create();
    $source = fake()->slug();

    $siteClientSettingsEditLink = $this->application()->make(SiteClientSettingsEditLink::class, [
        'site' => $site,
        'source' => $source,
    ]);

    expect($siteClientSettingsEditLink->url)
        ->toBe(route(RouteName::SITE_CLIENT_SETTINGS_EDIT, [$site, $source]));
});

test('render renders the client site settings edit link view', function (): void {
    $siteClientSettingsEditLink = $this->application()->make(SiteClientSettingsEditLink::class, [
        'site' => Site::factory()->create(),
        'source' => fake()->slug(),
    ]);

    expect($siteClientSettingsEditLink->render()->name())
        ->toBe('compass::components.site-client-settings-edit-link');
});
