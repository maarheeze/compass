<?php

declare(strict_types=1);

use Maarheeze\Compass\Http\ItemsPerPage;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\Site;
use Webmozart\Assert\Assert;

test('listed page is the servers in the order of their name', function (): void {
    $bravoServer = Server::factory()->create(['name' => 'bravo']);
    $alphaServer = Server::factory()->create(['name' => 'alpha']);

    $listedServersPage = Server::query()->listedPage(new ItemsPerPage(fake()->numberBetween(2, 100)));

    expect($listedServersPage->getCollection()->modelKeys())
        ->toEqual([$alphaServer->getKey(), $bravoServer->getKey()]);
});

test('listed page counts the sites of each server', function (): void {
    $server = Server::factory()->create();
    $siteCount = fake()->numberBetween(1, 3);
    Site::factory()
        ->count($siteCount)
        ->create(['server_id' => $server->id]);

    $listedServersPage = Server::query()->listedPage(new ItemsPerPage(fake()->numberBetween(1, 100)));

    expect(Assert::isInstanceOf($listedServersPage->getCollection()->sole(), Server::class)->sites_count)
        ->toBe($siteCount);
});

test('listed page has the given number of servers per page', function (): void {
    $itemsPerPage = fake()->numberBetween(1, 100);

    $listedServersPage = Server::query()->listedPage(new ItemsPerPage($itemsPerPage));

    expect($listedServersPage->perPage())
        ->toBe($itemsPerPage);
});

test('of source keeps a server of the source', function (): void {
    $serverOfSource = Server::factory()->create();

    $serversOfSource = Server::query()
        ->ofSource($serverOfSource->source)
        ->get();

    expect($serversOfSource->sole()->is($serverOfSource))
        ->toBeTrue();
});

test('of source leaves out a server of another source', function (): void {
    Server::factory()->create(['source' => fake()->unique()->slug()]);

    $serversOfSource = Server::query()
        ->ofSource(fake()->unique()->slug())
        ->get();

    expect($serversOfSource)
        ->toBeEmpty();
});
