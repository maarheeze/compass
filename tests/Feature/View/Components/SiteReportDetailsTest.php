<?php

declare(strict_types=1);

use Illuminate\Contracts\View\Factory as ViewFactory;
use Maarheeze\Compass\Models\SiteClientSettings;
use Maarheeze\Compass\Models\SiteReport;
use Maarheeze\Compass\View\Components\SiteReportDetails;

test('render renders the site report details view', function (): void {
    $siteReport = SiteReport::factory()->create();

    $siteReportDetails = new SiteReportDetails($siteReport, $this->application()->make(ViewFactory::class));

    expect($siteReportDetails->render()->name())
        ->toBe('compass::components.site-report-details');
});

test('client path is the path of the client settings of the site for the source of the report', function (): void {
    $siteReport = SiteReport::factory()->create();
    $siteClientSettings = SiteClientSettings::factory()->create([
        'site_id' => $siteReport->site_id,
        'source' => $siteReport->source,
        'path' => sprintf('/%s', fake()->slug()),
    ]);

    $siteReportDetails = new SiteReportDetails($siteReport, $this->application()->make(ViewFactory::class));

    expect($siteReportDetails->clientPath)
        ->toBe($siteClientSettings->path);
});

test('client path is null without client settings for the source of the report', function (): void {
    $siteReport = SiteReport::factory()->create();
    SiteClientSettings::factory()->create([
        'site_id' => $siteReport->site_id,
        'source' => fake()->unique()->slug(),
        'path' => sprintf('/%s', fake()->slug()),
    ]);

    $siteReportDetails = new SiteReportDetails($siteReport, $this->application()->make(ViewFactory::class));

    expect($siteReportDetails->clientPath)
        ->toBeNull();
});
