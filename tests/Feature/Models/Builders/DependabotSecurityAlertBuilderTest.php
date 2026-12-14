<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Maarheeze\Compass\Models\DependabotSecurityAlert;
use Maarheeze\Uuid\Uuid;

test('not returned by run keeps a dependabot security alert returned by another run', function (): void {
    $dependabotSecurityAlert = DependabotSecurityAlert::factory()->create();

    $dependabotSecurityAlertsNotReturnedByRun = DependabotSecurityAlert::query()
        ->notReturnedByRun(Uuid::generate())
        ->get();

    expect($dependabotSecurityAlertsNotReturnedByRun->sole()->is($dependabotSecurityAlert))
        ->toBeTrue();
});

test('not returned by run leaves out a dependabot security alert returned by the run', function (): void {
    $dependabotSecurityAlert = DependabotSecurityAlert::factory()->create();

    $dependabotSecurityAlertsNotReturnedByRun = DependabotSecurityAlert::query()
        ->notReturnedByRun($dependabotSecurityAlert->run_id)
        ->get();

    expect($dependabotSecurityAlertsNotReturnedByRun)
        ->toBeEmpty();
});

test('of external references keeps a dependabot security alert with one of the references', function (): void {
    $dependabotSecurityAlert = DependabotSecurityAlert::factory()->create();

    $dependabotSecurityAlertsOfExternalReferences = DependabotSecurityAlert::query()
        ->ofExternalReferences(new Collection([$dependabotSecurityAlert->external_reference]))
        ->get();

    expect($dependabotSecurityAlertsOfExternalReferences->sole()->is($dependabotSecurityAlert))
        ->toBeTrue();
});

test('of external references leaves out a dependabot security alert with another reference', function (): void {
    DependabotSecurityAlert::factory()->create();

    $dependabotSecurityAlertsOfExternalReferences = DependabotSecurityAlert::query()
        ->ofExternalReferences(new Collection([fake()->unique()->sha1()]))
        ->get();

    expect($dependabotSecurityAlertsOfExternalReferences)
        ->toBeEmpty();
});

test('of source keeps a dependabot security alert of the source', function (): void {
    $dependabotSecurityAlert = DependabotSecurityAlert::factory()->create();

    $dependabotSecurityAlertsOfSource = DependabotSecurityAlert::query()
        ->ofSource($dependabotSecurityAlert->source)
        ->get();

    expect($dependabotSecurityAlertsOfSource->sole()->is($dependabotSecurityAlert))
        ->toBeTrue();
});

test('of source leaves out a dependabot security alert of another source', function (): void {
    DependabotSecurityAlert::factory()->create(['source' => fake()->unique()->slug()]);

    $dependabotSecurityAlertsOfSource = DependabotSecurityAlert::query()
        ->ofSource(fake()->unique()->slug())
        ->get();

    expect($dependabotSecurityAlertsOfSource)
        ->toBeEmpty();
});
