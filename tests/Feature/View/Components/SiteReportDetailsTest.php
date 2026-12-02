<?php

declare(strict_types=1);

use Illuminate\Contracts\View\Factory as ViewFactory;
use Maarheeze\Compass\Models\SiteReport;
use Maarheeze\Compass\View\Components\SiteReportDetails;

test('render renders the site report details view', function (): void {
    $siteReport = SiteReport::factory()->create();

    $siteReportDetails = new SiteReportDetails($siteReport, $this->application()->make(ViewFactory::class));

    expect($siteReportDetails->render()->name())
        ->toBe('compass::components.site-report-details');
});
