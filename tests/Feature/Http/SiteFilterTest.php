<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Maarheeze\Compass\Http\SiteFilter;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\Site;

test('sites without a filter are all the sites', function (): void {
    $sites = Site::factory()
        ->count(2)
        ->create();
    $siteFilter = new SiteFilter(null, null);

    $filteredSites = $siteFilter->sites(Site::query())->get();

    expect($filteredSites->modelKeys())
        ->toEqualCanonicalizing($sites->modelKeys());
});

test('sites on a server and a php version are the sites on both', function (): void {
    $serverName = fake()->unique()->slug();
    $server = Server::factory()->create(['name' => $serverName]);
    $matchingSite = Site::factory()->create([
        'server_id' => $server->id,
        'php_version' => '8.4',
    ]);
    Site::factory()->create([
        'server_id' => $server->id,
        'php_version' => '8.3',
    ]);
    Site::factory()->create([
        'php_version' => '8.4',
    ]);
    $siteFilter = new SiteFilter($serverName, '8.4');

    $filteredSites = $siteFilter->sites(Site::query())->get();

    expect($filteredSites->sole()->is($matchingSite))
        ->toBeTrue();
});

test('php version filter is filtered on the php version', function (): void {
    $siteFilter = new SiteFilter(null, null);

    $phpVersionFilter = $siteFilter->phpVersionFilter(Site::query(), $this->application()->make(Translator::class));

    expect($phpVersionFilter->parameterNames)
        ->toBe([SiteFilter::PHP_VERSION_PARAMETER]);
});

test('php version filter counts only the sites on the chosen server', function (): void {
    $serverName = fake()->unique()->slug();
    $server = Server::factory()->create(['name' => $serverName]);
    Site::factory()->create([
        'server_id' => $server->id,
        'php_version' => '8.4',
    ]);
    Site::factory()->create([
        'php_version' => '8.3',
    ]);
    $siteFilter = new SiteFilter($serverName, null);

    $phpVersionFilter = $siteFilter->phpVersionFilter(Site::query(), $this->application()->make(Translator::class));

    expect($phpVersionFilter->options->sole()->queryParameters)
        ->toBe([SiteFilter::PHP_VERSION_PARAMETER => '8.4']);
});

test('php version filter counts the sites of every php version on a chosen php version', function (): void {
    Site::factory()->create(['php_version' => '8.4']);
    $siteFilter = new SiteFilter(null, '8.3');

    $phpVersionFilter = $siteFilter->phpVersionFilter(Site::query(), $this->application()->make(Translator::class));

    expect($phpVersionFilter->options->sole()->queryParameters)
        ->toBe([SiteFilter::PHP_VERSION_PARAMETER => '8.4']);
});

test('server filter is filtered on the server', function (): void {
    $siteFilter = new SiteFilter(null, null);

    $serverFilter = $siteFilter->serverFilter(Site::query(), Server::query(), $this->application()->make(Translator::class));

    expect($serverFilter->parameterNames)
        ->toBe([SiteFilter::SERVER_PARAMETER]);
});

test('server filter counts only the sites on the chosen php version', function (): void {
    $site = Site::factory()->create([
        'php_version' => '8.4',
    ]);
    Site::factory()->create([
        'php_version' => '8.3',
    ]);
    $siteFilter = new SiteFilter(null, '8.4');

    $serverFilter = $siteFilter->serverFilter(Site::query(), Server::query(), $this->application()->make(Translator::class));

    expect($serverFilter->options->sole()->queryParameters)
        ->toBe([SiteFilter::SERVER_PARAMETER => $site->server->name]);
});

test('server filter counts the sites on every server on a chosen server', function (): void {
    $site = Site::factory()->create();
    $siteFilter = new SiteFilter(fake()->unique()->slug(), null);

    $serverFilter = $siteFilter->serverFilter(Site::query(), Server::query(), $this->application()->make(Translator::class));

    expect($serverFilter->options->sole()->queryParameters)
        ->toBe([SiteFilter::SERVER_PARAMETER => $site->server->name]);
});
