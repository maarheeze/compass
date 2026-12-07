<?php

declare(strict_types=1);

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Support\Testing\Fakes\BusFake;
use Maarheeze\Compass\Collector\SiteReports\SiteClientSettingsCheck;
use Maarheeze\Compass\Collector\SiteReports\SiteClientSettingsService;
use Maarheeze\Compass\Collector\TaskType;
use Maarheeze\Compass\Models\Run;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteClientSettings;
use Maarheeze\Compass\Models\SiteReport;
use Webmozart\Assert\Assert;

test('update stores the check, the path and the key of the site', function (): void {
    $site = Site::factory()->create();
    $check = Assert::isInstanceOf(fake()->randomElement(SiteClientSettingsCheck::cases()), SiteClientSettingsCheck::class);
    $path = sprintf('/%s', fake()->slug());
    $key = fake()->sha1();

    $siteClientSettingsService = $this->application()->make(SiteClientSettingsService::class);
    $siteClientSettingsService->update($site, $check, $path, $key);

    $this->assertDatabaseHas(SiteClientSettings::class, [
        'site_id' => $site->id,
        'check' => $check,
        'key' => $key,
        'path' => $path,
    ]);
});

test('update deletes the report of a site whose check is disabled', function (): void {
    $siteReport = SiteReport::factory()->create();

    $siteClientSettingsService = $this->application()->make(SiteClientSettingsService::class);
    $siteClientSettingsService->update($siteReport->site, SiteClientSettingsCheck::DISABLED, null, null);

    $this->assertModelMissing($siteReport);
});

test('update keeps the report of a site whose check is not disabled', function (SiteClientSettingsCheck $check): void {
    $this->application()->instance(QueueingDispatcher::class, new BusFake($this->application()->make(QueueingDispatcher::class)));
    $siteReport = SiteReport::factory()->create();

    $siteClientSettingsService = $this->application()->make(SiteClientSettingsService::class);
    $siteClientSettingsService->update($siteReport->site, $check, null, null);

    $this->assertModelExists($siteReport);
})->with([
    'automatic' => [SiteClientSettingsCheck::AUTOMATIC],
    'enabled' => [SiteClientSettingsCheck::ENABLED],
]);

test('update starts an inspection of a site whose check is not disabled', function (SiteClientSettingsCheck $check): void {
    $this->application()->instance(QueueingDispatcher::class, new BusFake($this->application()->make(QueueingDispatcher::class)));
    $siteReport = SiteReport::factory()->create();

    $siteClientSettingsService = $this->application()->make(SiteClientSettingsService::class);
    $siteClientSettingsService->update($siteReport->site, $check, null, null);

    $this->assertDatabaseHas(Run::class, [
        'subject_type' => $siteReport->site->getMorphClass(),
        'subject_id' => $siteReport->site->id,
        'task' => TaskType::SITE_REPORTS,
    ]);
})->with([
    'automatic' => [SiteClientSettingsCheck::AUTOMATIC],
    'enabled' => [SiteClientSettingsCheck::ENABLED],
]);

test('update starts no inspection of a site whose check is disabled', function (): void {
    $this->application()->instance(QueueingDispatcher::class, new BusFake($this->application()->make(QueueingDispatcher::class)));
    $siteReport = SiteReport::factory()->create();

    $siteClientSettingsService = $this->application()->make(SiteClientSettingsService::class);
    $siteClientSettingsService->update($siteReport->site, SiteClientSettingsCheck::DISABLED, null, null);

    $this->assertDatabaseMissing(Run::class, [
        'subject_id' => $siteReport->site->id,
    ]);
});
