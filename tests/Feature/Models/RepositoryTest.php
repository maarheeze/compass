<?php

declare(strict_types=1);

use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\SecurityAlert;

test('compare url compares the base commit with the default branch', function (): void {
    $repository = Repository::factory()->create(['source_url' => fake()->url()]);
    $baseCommitHash = fake()->sha1();

    $compareUrl = $repository->compareUrl($baseCommitHash);

    expect($compareUrl)
        ->toBe(sprintf('%s/compare/%s...%s', $repository->source_url, $baseCommitHash, $repository->default_branch));
});

test('compare url is null for a repository without a source url', function (): void {
    $repository = Repository::factory()->create(['source_url' => null]);

    $compareUrl = $repository->compareUrl(fake()->sha1());

    expect($compareUrl)
        ->toBeNull();
});

test('alerts including children keeps an alert of a security alert of the repository', function (): void {
    $repository = Repository::factory()->create();
    $securityAlertAlert = Alert::factory()
        ->securityAlertCritical()
        ->for(SecurityAlert::factory()->for($repository), 'subject')
        ->create();

    $alertsIncludingChildren = $repository
        ->alertsIncludingChildren()
        ->get();

    expect($alertsIncludingChildren->sole()->is($securityAlertAlert))
        ->toBeTrue();
});
