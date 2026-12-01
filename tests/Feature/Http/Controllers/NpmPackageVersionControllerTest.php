<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\PackageLockPackageCollection;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\PackageLockPackage;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;

test('show contains the package name with a scope', function (): void {
    $packageName = sprintf('@%s/%s', fake()->slug(), fake()->slug());
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::NPM_PACKAGE_VERSION, [
        'packageName' => $packageName,
        'version' => fake()->semver(),
    ]));

    $response->assertViewHas('packageName', $packageName);
});

test('show contains the version', function (): void {
    $version = fake()->semver();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::NPM_PACKAGE_VERSION, [
        'packageName' => fake()->slug(),
        'version' => $version,
    ]));

    $response->assertViewHas('version', $version);
});

test('show contains the locked packages of the version', function (): void {
    $lockedPackage = PackageLockPackage::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::NPM_PACKAGE_VERSION, [
        'packageName' => $lockedPackage->name,
        'version' => $lockedPackage->version,
    ]));

    $response->assertViewHas('lockedPackages', static function (PackageLockPackageCollection $lockedPackages) use ($lockedPackage): bool {
        return $lockedPackages->sole()->is($lockedPackage);
    });
});
