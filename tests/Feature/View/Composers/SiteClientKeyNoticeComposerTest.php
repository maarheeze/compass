<?php

declare(strict_types=1);

use Illuminate\Contracts\View\Factory as ViewFactory;
use Maarheeze\Compass\Models\SiteClientSettings;
use Maarheeze\Compass\Models\SiteReport;
use Maarheeze\Compass\View\Composers\SiteClientKeyNoticeComposer;

test('key is the key in the client settings of the site', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create(['key' => fake()->sha1()]);
    $siteReport = SiteReport::factory()->for($siteClientSettings->site)->create();

    $siteClientKeyNoticeComposer = $this->application()->make(SiteClientKeyNoticeComposer::class);
    $siteClientKeyNoticeView = $this->application()
        ->make(ViewFactory::class)
        ->make('compass::components.site-client-key-notice', ['siteReport' => $siteReport]);
    $siteClientKeyNoticeComposer->compose($siteClientKeyNoticeView);

    expect($siteClientKeyNoticeView->getData()['key'])
        ->toBe($siteClientSettings->key);
});
