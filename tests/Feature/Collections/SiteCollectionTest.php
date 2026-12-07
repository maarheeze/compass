<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\SiteCollection;
use Maarheeze\Compass\Http\SiteFilter;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\View\FilterOption;

test('php version filter options count the sites per php version, newest first', function (): void {
    $sites = new SiteCollection([
        Site::factory()->make(['php_version' => '8.3']),
        Site::factory()->make(['php_version' => '8.4']),
        Site::factory()->make(['php_version' => '8.4']),
    ]);

    $phpVersionFilterOptions = $sites->phpVersionFilterOptions();

    expect($phpVersionFilterOptions->all())
        ->toEqual([
            new FilterOption('8.4', 2, [SiteFilter::PHP_VERSION_PARAMETER => '8.4'], null),
            new FilterOption('8.3', 1, [SiteFilter::PHP_VERSION_PARAMETER => '8.3'], null),
        ]);
});

test('php version filter options leave out the sites without a known php version', function (): void {
    $sites = new SiteCollection([
        Site::factory()->make(['php_version' => null]),
    ]);

    $phpVersionFilterOptions = $sites->phpVersionFilterOptions();

    expect($phpVersionFilterOptions)
        ->toBeEmpty();
});

test('server filter options count the sites per server in the order of the server name', function (): void {
    $sites = new SiteCollection([
        Site::factory()->make()->setRelation('server', Server::factory()->make(['name' => 'web-2'])),
        Site::factory()->make()->setRelation('server', Server::factory()->make(['name' => 'web-10'])),
        Site::factory()->make()->setRelation('server', Server::factory()->make(['name' => 'web-2'])),
    ]);

    $serverFilterOptions = $sites->serverFilterOptions();

    expect($serverFilterOptions->all())
        ->toEqual([
            new FilterOption('web-2', 2, [SiteFilter::SERVER_PARAMETER => 'web-2'], null),
            new FilterOption('web-10', 1, [SiteFilter::SERVER_PARAMETER => 'web-10'], null),
        ]);
});

test('lowest php version is the lowest known php version among the sites', function (): void {
    $sites = new SiteCollection([
        Site::factory()->make(['php_version' => '8.10']),
        Site::factory()->make(['php_version' => '8.9']),
        Site::factory()->make(['php_version' => null]),
    ]);

    $lowestPhpVersion = $sites->lowestPhpVersion();

    expect($lowestPhpVersion)
        ->toBe('8.9');
});

test('lowest php version is null for sites without a known php version', function (): void {
    $sites = new SiteCollection([
        Site::factory()->make(['php_version' => null]),
    ]);

    $lowestPhpVersion = $sites->lowestPhpVersion();

    expect($lowestPhpVersion)
        ->toBeNull();
});
