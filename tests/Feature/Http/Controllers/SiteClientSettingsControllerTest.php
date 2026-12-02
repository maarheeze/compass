<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\SiteReports\SiteClientSettingsCheck;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteClientSettings;
use Maarheeze\Compass\Models\User;
use Maarheeze\Compass\Providers\AuthenticationProvider;

test('edit contains the path of the client settings of the site', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create([
        'path' => sprintf('/%s', fake()->slug()),
    ]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE_CLIENT_SETTINGS_EDIT, $siteClientSettings->site));

    $response->assertViewHas('path', $siteClientSettings->path);
});

test('edit contains no path for a site without client settings', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE_CLIENT_SETTINGS_EDIT, Site::factory()->create()));

    $response->assertViewHas('path', null);
});

test('update creates the client settings of the site', function (): void {
    $site = Site::factory()->create();
    $path = sprintf('/%s', fake()->slug());
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->patch(route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, $site), [
        'check' => SiteClientSettingsCheck::AUTOMATIC->value,
        'path' => $path,
    ]);

    $this->assertDatabaseHas(SiteClientSettings::class, [
        'site_id' => $site->id,
        'path' => $path,
    ]);
});

test('update changes the path of existing client settings', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create();
    $path = sprintf('/%s', fake()->slug());
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->patch(route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, $siteClientSettings->site), [
        'check' => SiteClientSettingsCheck::AUTOMATIC->value,
        'path' => $path,
    ]);

    $this->assertDatabaseHas(SiteClientSettings::class, [
        'id' => $siteClientSettings->id,
        'path' => $path,
    ]);
});

test('update clears the path when left empty', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create([
        'path' => sprintf('/%s', fake()->slug()),
    ]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->patch(route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, $siteClientSettings->site), [
        'check' => SiteClientSettingsCheck::AUTOMATIC->value,
        'path' => '',
    ]);

    $this->assertDatabaseHas(SiteClientSettings::class, [
        'id' => $siteClientSettings->id,
        'path' => null,
    ]);
});

test('update sends the user back to the site', function (): void {
    $site = Site::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->patch(route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, $site), [
        'check' => SiteClientSettingsCheck::AUTOMATIC->value,
        'path' => '',
    ]);

    $response->assertRedirect(route(RouteName::SITE, $site));
});

test('update refuses a path that does not start with a slash', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->patch(
        route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, Site::factory()->create()),
        [
            'check' => SiteClientSettingsCheck::AUTOMATIC->value,
            'path' => fake()->slug(),
        ],
    );

    $response->assertSessionHasErrors('path');
});

test('edit contains the check of the client settings of the site', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create([
        'check' => SiteClientSettingsCheck::DISABLED,
    ]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE_CLIENT_SETTINGS_EDIT, $siteClientSettings->site));

    $response->assertViewHas('check', SiteClientSettingsCheck::DISABLED);
});

test('edit contains the automatic check for a site without client settings', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE_CLIENT_SETTINGS_EDIT, Site::factory()->create()));

    $response->assertViewHas('check', SiteClientSettingsCheck::AUTOMATIC);
});

test('update changes the check of existing client settings', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create([
        'check' => SiteClientSettingsCheck::AUTOMATIC,
    ]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->patch(route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, $siteClientSettings->site), [
        'check' => SiteClientSettingsCheck::DISABLED->value,
        'path' => '',
    ]);

    $this->assertDatabaseHas(SiteClientSettings::class, [
        'id' => $siteClientSettings->id,
        'check' => SiteClientSettingsCheck::DISABLED,
    ]);
});

test('update refuses an unknown check', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->patch(
        route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, Site::factory()->create()),
        [
            'check' => fake()->slug(),
            'path' => '',
        ],
    );

    $response->assertSessionHasErrors('check');
});

test('edit contains the key of the client settings of the site', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create(['key' => fake()->sha1()]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->get(route(RouteName::SITE_CLIENT_SETTINGS_EDIT, $siteClientSettings->site));

    $response->assertViewHas('key', $siteClientSettings->key);
});

test('edit contains the key that was entered before a refusal', function (): void {
    $enteredKey = fake()->lexify('???????');
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->withSession(['_old_input' => ['key' => $enteredKey]])
        ->get(route(RouteName::SITE_CLIENT_SETTINGS_EDIT, Site::factory()->create()));

    $response->assertViewHas('key', $enteredKey);
});

test('edit shows why a key was refused', function (): void {
    $site = Site::factory()->create();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->followingRedirects()
        ->from(route(RouteName::SITE_CLIENT_SETTINGS_EDIT, $site))
        ->patch(route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, $site), [
            'check' => SiteClientSettingsCheck::AUTOMATIC->value,
            'path' => '',
            'key' => fake()->lexify('???????'),
        ]);

    $response->assertSeeText('The key field must be at least 8 characters.');
});

test('update changes the key of existing client settings', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create();
    $key = fake()->sha1();
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->patch(route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, $siteClientSettings->site), [
        'check' => SiteClientSettingsCheck::AUTOMATIC->value,
        'path' => '',
        'key' => $key,
    ]);

    $this->assertDatabaseHas(SiteClientSettings::class, [
        'id' => $siteClientSettings->id,
        'key' => $key,
    ]);
});

test('update clears the key when left empty', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create(['key' => fake()->sha1()]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $this->patch(route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, $siteClientSettings->site), [
        'check' => SiteClientSettingsCheck::AUTOMATIC->value,
        'path' => '',
        'key' => '',
    ]);

    $this->assertDatabaseHas(SiteClientSettings::class, [
        'id' => $siteClientSettings->id,
        'key' => null,
    ]);
});

test('update keeps the key the site already has', function (): void {
    $siteClientSettings = SiteClientSettings::factory()->create(['key' => fake()->sha1()]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->patch(route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, $siteClientSettings->site), [
        'check' => SiteClientSettingsCheck::AUTOMATIC->value,
        'path' => '',
        'key' => $siteClientSettings->key,
    ]);

    $response->assertSessionHasNoErrors();
});

test('update refuses a key shorter than 8 characters', function (): void {
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->patch(
        route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, Site::factory()->create()),
        [
            'check' => SiteClientSettingsCheck::AUTOMATIC->value,
            'path' => '',
            'key' => fake()->lexify('???????'),
        ],
    );

    $response->assertSessionHasErrors('key');
});

test('update refuses the key of another site', function (): void {
    $otherSiteClientSettings = SiteClientSettings::factory()->create(['key' => fake()->sha1()]);
    $this->actingAs(User::factory()->create(), AuthenticationProvider::GUARD);

    $response = $this->patch(
        route(RouteName::SITE_CLIENT_SETTINGS_UPDATE, Site::factory()->create()),
        [
            'check' => SiteClientSettingsCheck::AUTOMATIC->value,
            'path' => '',
            'key' => $otherSiteClientSettings->key,
        ],
    );

    $response->assertSessionHasErrors('key');
});
