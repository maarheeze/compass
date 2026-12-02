<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\SiteReports\SiteClientSettingsCheck;
use Maarheeze\Compass\Collector\SiteReports\SiteClientSettingsService;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteClientSettings;
use Maarheeze\Compass\Models\SiteReport;
use Webmozart\Assert\Assert;

test('update stores the check and the path of the site', function (): void {
    $site = Site::factory()->create();
    $check = Assert::isInstanceOf(fake()->randomElement(SiteClientSettingsCheck::cases()), SiteClientSettingsCheck::class);
    $path = sprintf('/%s', fake()->slug());

    $siteClientSettingsService = $this->application()->make(SiteClientSettingsService::class);
    $siteClientSettingsService->update($site, $check, $path);

    $this->assertDatabaseHas(SiteClientSettings::class, [
        'site_id' => $site->id,
        'check' => $check,
        'path' => $path,
    ]);
});

test('update deletes the report of a site whose check is disabled', function (): void {
    $siteReport = SiteReport::factory()->create();

    $siteClientSettingsService = $this->application()->make(SiteClientSettingsService::class);
    $siteClientSettingsService->update($siteReport->site, SiteClientSettingsCheck::DISABLED, null);

    $this->assertModelMissing($siteReport);
});

test('update keeps the report of a site whose check is not disabled', function (SiteClientSettingsCheck $check): void {
    $siteReport = SiteReport::factory()->create();

    $siteClientSettingsService = $this->application()->make(SiteClientSettingsService::class);
    $siteClientSettingsService->update($siteReport->site, $check, null);

    $this->assertModelExists($siteReport);
})->with([
    'automatic' => [SiteClientSettingsCheck::AUTOMATIC],
    'enabled' => [SiteClientSettingsCheck::ENABLED],
]);
