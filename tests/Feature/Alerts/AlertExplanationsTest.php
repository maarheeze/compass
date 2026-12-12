<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use Illuminate\Translation\Translator;
use Maarheeze\Compass\Alerts\AlertExplanations;
use Maarheeze\Compass\Alerts\Types\SiteEndpointDown;

test('explanation is the package file of the alert type', function (): void {
    $alertType = new SiteEndpointDown();
    $packageLangPath = sprintf('%s/%s', sys_get_temp_dir(), fake()->uuid());
    $this->application()
        ->make(Translator::class)
        ->addNamespace('compass', $packageLangPath);
    $packageExplanationPath = sprintf('%s/en/alert-explanations/%s.md', $packageLangPath, $alertType->identifier());
    $packageExplanation = fake()->paragraph();
    $filesystem = $this->application()->make(Filesystem::class);
    $filesystem->ensureDirectoryExists(dirname($packageExplanationPath));
    $filesystem->put($packageExplanationPath, $packageExplanation);

    $alertExplanations = $this->application()->make(AlertExplanations::class);
    $explanation = $alertExplanations->explanation($alertType);

    expect($explanation)
        ->toBe($packageExplanation);
});

test('explanation is the host file of the alert type before the package file', function (): void {
    $alertType = new SiteEndpointDown();
    $packageLangPath = sprintf('%s/%s', sys_get_temp_dir(), fake()->uuid());
    $hostLangPath = sprintf('%s/%s', sys_get_temp_dir(), fake()->uuid());
    $this->application()
        ->make(Translator::class)
        ->addNamespace('compass', $packageLangPath);
    $this->application()->useLangPath($hostLangPath);
    $packageExplanationPath = sprintf('%s/en/alert-explanations/%s.md', $packageLangPath, $alertType->identifier());
    $hostExplanationPath = sprintf('%s/vendor/compass/en/alert-explanations/%s.md', $hostLangPath, $alertType->identifier());
    $hostExplanation = fake()->paragraph();
    $filesystem = $this->application()->make(Filesystem::class);
    $filesystem->ensureDirectoryExists(dirname($packageExplanationPath));
    $filesystem->put($packageExplanationPath, fake()->paragraph());
    $filesystem->ensureDirectoryExists(dirname($hostExplanationPath));
    $filesystem->put($hostExplanationPath, $hostExplanation);

    $alertExplanations = $this->application()->make(AlertExplanations::class);
    $explanation = $alertExplanations->explanation($alertType);

    expect($explanation)
        ->toBe($hostExplanation);
});

test('explanation is the file of the fallback locale when the locale has none', function (): void {
    $alertType = new SiteEndpointDown();
    $packageLangPath = sprintf('%s/%s', sys_get_temp_dir(), fake()->uuid());
    $translator = $this->application()->make(Translator::class);
    $translator->addNamespace('compass', $packageLangPath);
    $translator->setLocale('nl');
    $translator->setFallback('en');
    $fallbackExplanationPath = sprintf('%s/en/alert-explanations/%s.md', $packageLangPath, $alertType->identifier());
    $fallbackExplanation = fake()->paragraph();
    $filesystem = $this->application()->make(Filesystem::class);
    $filesystem->ensureDirectoryExists(dirname($fallbackExplanationPath));
    $filesystem->put($fallbackExplanationPath, $fallbackExplanation);

    $alertExplanations = $this->application()->make(AlertExplanations::class);
    $explanation = $alertExplanations->explanation($alertType);

    expect($explanation)
        ->toBe($fallbackExplanation);
});

test('explanation is null when the alert type has no file', function (): void {
    $this->application()
        ->make(Translator::class)
        ->addNamespace('compass', sprintf('%s/%s', sys_get_temp_dir(), fake()->uuid()));

    $alertExplanations = $this->application()->make(AlertExplanations::class);
    $explanation = $alertExplanations->explanation(new SiteEndpointDown());

    expect($explanation)
        ->toBeNull();
});
