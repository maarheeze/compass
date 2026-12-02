<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\SiteReports\Jobs\InspectSite;
use Maarheeze\Compass\Collector\SiteReports\Jobs\InspectSites;
use Maarheeze\Compass\Collector\TaskType;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Uuid\Uuid;
use Webmozart\Assert\Assert;

test('handle adds the inspection of a collected site to its batch', function (): void {
    $site = Site::factory()->create();

    [$inspectSites, $batchFake] = new InspectSites()->withFakeBatch();
    $this->application()->call([$inspectSites, 'handle']);

    $addedSiteIds = array_map(
        static function (mixed $inspectSite): Uuid {
            return Assert::isInstanceOf($inspectSite, InspectSite::class)->site->id;
        },
        $batchFake->added,
    );

    expect($addedSiteIds)
        ->toEqual([$site->id]);
});

test('handle leaves out a missing site', function (): void {
    Site::factory()->create(['missing_at' => fake()->dateTime()]);

    [$inspectSites, $batchFake] = new InspectSites()->withFakeBatch();
    $this->application()->call([$inspectSites, 'handle']);

    expect($batchFake->added)
        ->toBeEmpty();
});

test('lock key is the site reports task', function (): void {
    $inspectSites = new InspectSites();
    $lockKey = $inspectSites->lockKey();

    expect($lockKey)
        ->toBe(TaskType::SITE_REPORTS->value);
});
