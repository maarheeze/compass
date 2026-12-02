<?php

declare(strict_types=1);

use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Support\Testing\Fakes\BusFake;
use Maarheeze\Compass\Collector\Runs\InspectRequestingSite;
use Maarheeze\Compass\Collector\TaskType;
use Maarheeze\Compass\Models\Run;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteReport;

test('handle starts a site inspection run of the site with the key', function (): void {
    $this->application()->instance(QueueingDispatcher::class, new BusFake($this->application()->make(QueueingDispatcher::class)));
    $key = fake()->sha1();
    $site = Site::factory()->create(['key' => $key]);
    SiteReport::factory()->create(['site_id' => $site->id]);

    $inspectRequestingSite = new InspectRequestingSite($key);
    $this->application()->call([$inspectRequestingSite, 'handle']);

    $this->assertDatabaseHas(Run::class, [
        'subject_type' => $site->getMorphClass(),
        'subject_id' => $site->id,
        'task' => TaskType::SITE_REPORTS,
    ]);
});

test('handle starts nothing when no site has the key', function (): void {
    $busFake = new BusFake($this->application()->make(QueueingDispatcher::class));
    $this->application()->instance(QueueingDispatcher::class, $busFake);
    SiteReport::factory()->create();

    $inspectRequestingSite = new InspectRequestingSite(fake()->sha1());
    $this->application()->call([$inspectRequestingSite, 'handle']);

    $busFake->assertNothingDispatched();
});
