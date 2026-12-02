<?php

declare(strict_types=1);

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Support\Testing\Fakes\BusFake;
use Maarheeze\Compass\Collector\CollectorType;
use Maarheeze\Compass\Collector\Runs\InspectRequestingSite;
use Maarheeze\Compass\Models\Run;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteReport;

test('handle starts a site inspection run of the site with the key for the client source', function (): void {
    $this->application()->instance(QueueingDispatcher::class, new BusFake($this->application()->make(QueueingDispatcher::class)));
    $source = fake()->slug();
    $this->setConfiguration('compass.sources', [
        $source => ['driver' => 'compass-client', 'path' => '/_compass'],
    ]);
    $key = fake()->sha1();
    $site = Site::factory()->create(['key' => $key]);
    SiteReport::factory()->create(['site_id' => $site->id]);

    $inspectRequestingSite = new InspectRequestingSite($key);
    $this->application()->call([$inspectRequestingSite, 'handle']);

    $inspectedSources = Run::query()
        ->where('subject_type', $site->getMorphClass())
        ->where('subject_id', $site->id)
        ->where('collector', CollectorType::SITE_REPORTS)
        ->pluck('source');

    expect($inspectedSources->all())
        ->toBe([$source]);
});

test('handle starts nothing when no site has the key', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    SiteReport::factory()->create();

    $inspectRequestingSite = new InspectRequestingSite(fake()->sha1());
    $this->application()->call([$inspectRequestingSite, 'handle']);

    $busFake->assertNothingDispatched();
});
