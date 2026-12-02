<?php

declare(strict_types=1);

use Illuminate\Contracts\View\Factory as ViewFactory;
use Maarheeze\Compass\Collector\SiteReports\SiteReportStatus;
use Maarheeze\Compass\Models\SiteClientSettings;
use Maarheeze\Compass\Models\SiteReport;
use Maarheeze\Compass\View\Components\SiteClientKeyNotice;

test('render renders the site client key notice view', function (): void {
    $siteReport = SiteReport::factory()->create();

    $siteClientKeyNotice = new SiteClientKeyNotice($siteReport, $this->application()->make(ViewFactory::class));

    expect($siteClientKeyNotice->render()->name())
        ->toBe('compass::components.site-client-key-notice');
});

test('key is the key in the client settings of the site', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create(['key' => fake()->sha1()]);
    $siteReport = SiteReport::factory()->for($siteClientSettings->site)->create();

    $siteClientKeyNotice = new SiteClientKeyNotice($siteReport, $this->application()->make(ViewFactory::class));

    expect($siteClientKeyNotice->key)
        ->toBe($siteClientSettings->key);
});

test('should render when the client refused the key', function (): void {
    $siteReport = SiteReport::factory()->create(['status' => SiteReportStatus::UNAUTHORISED]);

    $siteClientKeyNotice = new SiteClientKeyNotice($siteReport, $this->application()->make(ViewFactory::class));

    expect($siteClientKeyNotice->shouldRender())
        ->toBeTrue();
});

test('should not render when the client did not refuse the key', function (): void {
    $siteReport = SiteReport::factory()->create([
        'status' => fake()->randomElement([
            SiteReportStatus::INCORRECT,
            SiteReportStatus::OK,
            SiteReportStatus::UNKNOWN,
        ]),
    ]);

    $siteClientKeyNotice = new SiteClientKeyNotice($siteReport, $this->application()->make(ViewFactory::class));

    expect($siteClientKeyNotice->shouldRender())
        ->toBeFalse();
});
