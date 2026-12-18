<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\SiteReports\SiteClientSettingsCheck;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteClientSettings;

test('client check is the check in the client settings of the site', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create();

    $clientCheck = $siteClientSettings->site->clientCheck();

    expect($clientCheck)
        ->toBe($siteClientSettings->check);
});

test('client check is automatic for a site without client settings', function (): void {
    $site = Site::factory()->create();

    $clientCheck = $site->clientCheck();

    expect($clientCheck)
        ->toBe(SiteClientSettingsCheck::AUTOMATIC);
});
