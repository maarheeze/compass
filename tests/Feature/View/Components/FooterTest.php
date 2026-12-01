<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Illuminate\Config\Repository as Config;
use Maarheeze\Compass\View\Components\Footer;

test('compass version is the version composer installed', function (): void {
    $footer = $this->application()->make(Footer::class);

    expect($footer->compassVersion)
        ->toBe(InstalledVersions::getPrettyVersion('maarheeze/compass'));
});

test('organisation is the configured organisation', function (): void {
    $organisation = fake()->slug();
    $this->application()
        ->make(Config::class)
        ->set('compass.authentication.github.organisation', $organisation);

    $footer = $this->application()->make(Footer::class);

    expect($footer->organisation)
        ->toBe($organisation);
});

test('organisation url is the organisation on github', function (): void {
    $organisation = fake()->slug();

    $footer = $this->application()->make(Footer::class, ['organisation' => $organisation]);

    expect($footer->organisationUrl)
        ->toBe(sprintf('https://github.com/%s', $organisation));
});

test('release url is the release of a tagged version on github', function (): void {
    $compassVersion = fake()->semver();

    $footer = $this->application()->make(Footer::class, ['compassVersion' => $compassVersion]);

    expect($footer->releaseUrl)
        ->toBe(sprintf('https://github.com/maarheeze/compass/releases/tag/%s', $compassVersion));
});

test('release url is null for a development version', function (): void {
    $footer = $this->application()->make(Footer::class, ['compassVersion' => sprintf('dev-%s', fake()->slug())]);

    expect($footer->releaseUrl)
        ->toBeNull();
});
