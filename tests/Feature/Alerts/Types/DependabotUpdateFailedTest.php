<?php

declare(strict_types=1);

use Maarheeze\Compass\Alerts\Types\DependabotUpdateFailed;
use Maarheeze\Compass\Models\Repository;

test('provider page url is the dependabot updates page of the repository', function (): void {
    $repository = Repository::factory()->create(['source_url' => fake()->url()]);

    $providerPageUrl = new DependabotUpdateFailed()->providerPageUrl($repository);

    expect($providerPageUrl)
        ->toBe(sprintf('%s/network/updates', $repository->source_url));
});

test('provider page url is null for a repository without a source url', function (): void {
    $repository = Repository::factory()->create(['source_url' => null]);

    $providerPageUrl = new DependabotUpdateFailed()->providerPageUrl($repository);

    expect($providerPageUrl)
        ->toBeNull();
});
