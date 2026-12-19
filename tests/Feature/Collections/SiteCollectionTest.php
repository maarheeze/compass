<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\SiteCollection;
use Maarheeze\Compass\Models\Site;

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
