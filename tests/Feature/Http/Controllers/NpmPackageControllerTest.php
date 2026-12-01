<?php

declare(strict_types=1);

use Maarheeze\Compass\Analyser\Npm\PackageUsages;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\PackageJson;
use Maarheeze\Compass\Models\PackageJsonPackage;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;

test('show contains the package name with a scope', function (): void {
    $packageName = sprintf('@%s/%s', fake()->slug(), fake()->slug());
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::NPM_PACKAGE, $packageName));

    $response->assertViewHas('packageName', $packageName);
});

test('show contains the package usages', function (): void {
    $repository = Repository::factory()->create(['package_json_version' => fake()->sha1()]);
    $packageJson = PackageJson::factory()->create(['repository_id' => $repository->id]);
    $namedPackage = PackageJsonPackage::factory()->create(['package_json_id' => $packageJson->id]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::NPM_PACKAGE, $namedPackage->name));

    $response->assertViewHas('packageUsages', static function (PackageUsages $packageUsages) use ($namedPackage): bool {
        return $packageUsages->namedPackages->sole()->is($namedPackage);
    });
});
