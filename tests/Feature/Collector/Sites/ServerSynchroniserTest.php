<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\CollectedSiteCollection;
use Maarheeze\Compass\Collector\Sites\ServerSynchroniser;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\ServerMonitor;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Tests\Fixtures\CollectedSiteFactory;

test('store servers creates the server of a collected site', function (): void {
    $collectedSite = CollectedSiteFactory::make();
    $source = fake()->slug();

    $serverSynchroniser = $this->application()->make(ServerSynchroniser::class);
    $serverSynchroniser->storeServers(new CollectedSiteCollection([$collectedSite]), $source);

    $this->assertDatabaseHas(Server::class, [
        'source' => $source,
        'external_id' => $collectedSite->serverExternalId,
        'name' => $collectedSite->serverName,
        'ip_address' => $collectedSite->serverIpAddress,
        'operating_system' => $collectedSite->serverOperatingSystem,
    ]);
});

test('store servers updates the name of a known server', function (): void {
    $server = Server::factory()->create();
    $collectedSite = CollectedSiteFactory::onServer($server->external_id);

    $serverSynchroniser = $this->application()->make(ServerSynchroniser::class);
    $serverSynchroniser->storeServers(new CollectedSiteCollection([$collectedSite]), $server->source);

    $this->assertDatabaseHas(Server::class, [
        'id' => $server->id,
        'name' => $collectedSite->serverName,
    ]);
});

test('store servers stores a server shared by two collected sites once', function (): void {
    $serverExternalId = fake()->numerify('#######');
    $source = fake()->slug();

    $serverSynchroniser = $this->application()->make(ServerSynchroniser::class);
    $serverSynchroniser->storeServers(new CollectedSiteCollection([
        CollectedSiteFactory::onServer($serverExternalId),
        CollectedSiteFactory::onServer($serverExternalId),
    ]), $source);

    $storedServer = Server::query()
        ->where('source', $source)
        ->sole();

    expect($storedServer->external_id)
        ->toBe($serverExternalId);
});

test('delete servers without sites deletes a server no site links to', function (): void {
    $server = Server::factory()->create();

    $serverSynchroniser = $this->application()->make(ServerSynchroniser::class);
    $serverSynchroniser->deleteServersWithoutSites($server->source);

    $this->assertModelMissing($server);
});

test('delete servers without sites deletes the alerts of a server no site links to', function (): void {
    $server = Server::factory()->create();
    $alert = Alert::factory()
        ->for($server, 'subject')
        ->create();

    $serverSynchroniser = $this->application()->make(ServerSynchroniser::class);
    $serverSynchroniser->deleteServersWithoutSites($server->source);

    $this->assertModelMissing($alert);
});

test('delete servers without sites deletes the alerts of the monitors of a server no site links to', function (): void {
    $serverMonitor = ServerMonitor::factory()->create();
    $alert = Alert::factory()
        ->serverMonitorAlert()
        ->for($serverMonitor, 'subject')
        ->create();

    $serverSynchroniser = $this->application()->make(ServerSynchroniser::class);
    $serverSynchroniser->deleteServersWithoutSites($serverMonitor->server->source);

    $this->assertModelMissing($alert);
});

test('delete servers without sites keeps a server a missing site still links to', function (): void {
    $site = Site::factory()->create(['missing_at' => fake()->dateTime()]);

    $serverSynchroniser = $this->application()->make(ServerSynchroniser::class);
    $serverSynchroniser->deleteServersWithoutSites($site->server->source);

    $this->assertModelExists($site->server);
});

test('delete servers without sites keeps a server of another source', function (): void {
    $server = Server::factory()->create();

    $serverSynchroniser = $this->application()->make(ServerSynchroniser::class);
    $serverSynchroniser->deleteServersWithoutSites(fake()->unique()->slug());

    $this->assertModelExists($server);
});
