<?php

declare(strict_types=1);

use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\View\Components\SiteTabs;

test('render renders the site tabs view', function (): void {
    $siteTabs = $this->application()->make(SiteTabs::class, ['site' => Site::factory()->create()]);

    expect($siteTabs->render()->name())
        ->toBe('compass::components.site-tabs');
});
