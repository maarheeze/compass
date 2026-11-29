<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\SiteReports\Jobs\InspectSite;
use Maarheeze\Compass\CompassNamespace;

test('contains is true for a class of compass', function (): void {
    $compassNamespace = new CompassNamespace();

    expect($compassNamespace->contains(InspectSite::class))
        ->toBeTrue();
});

test('contains is false for a class of the host', function (): void {
    $compassNamespace = new CompassNamespace();

    expect($compassNamespace->contains(sprintf('App\\Jobs\\%s', ucfirst(fake()->word()))))
        ->toBeFalse();
});

test('contains is false for a class of a package whose namespace starts with the same name', function (): void {
    $compassNamespace = new CompassNamespace();

    expect($compassNamespace->contains(sprintf('Maarheeze\\CompassClient\\%s', ucfirst(fake()->word()))))
        ->toBeFalse();
});
