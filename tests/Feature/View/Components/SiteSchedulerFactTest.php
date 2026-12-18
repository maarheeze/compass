<?php

declare(strict_types=1);

use Maarheeze\Compass\Models\SiteReport;
use Maarheeze\Compass\View\Components\SiteSchedulerFact;

test('render renders the site scheduler fact view', function (): void {
    $siteSchedulerFact = $this->application()->make(SiteSchedulerFact::class, ['siteReport' => SiteReport::factory()->create()]);

    expect($siteSchedulerFact->render()->name())
        ->toBe('compass::components.site-scheduler-fact');
});
