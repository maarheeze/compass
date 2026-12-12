<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use Illuminate\Translation\Translator;
use Maarheeze\Compass\Alerts\Types\SiteEndpointDown;
use Maarheeze\Compass\View\Components\AlertExplanation;

test('explanation html is the explanation of the alert type rendered from markdown', function (): void {
    $alertType = new SiteEndpointDown();
    $packageLangPath = sprintf('%s/%s', sys_get_temp_dir(), fake()->uuid());
    $this->application()
        ->make(Translator::class)
        ->addNamespace('compass', $packageLangPath);
    $explanationPath = sprintf('%s/en/alert-explanations/%s.md', $packageLangPath, $alertType->identifier());
    $filesystem = $this->application()->make(Filesystem::class);
    $filesystem->ensureDirectoryExists(dirname($explanationPath));
    $filesystem->put($explanationPath, 'Check `composer.lock`.');

    $alertExplanation = $this->application()->make(AlertExplanation::class, ['identifier' => $alertType->identifier()]);

    expect($alertExplanation->explanationHtml?->toHtml())
        ->toBe("<p>Check <code>composer.lock</code>.</p>\n");
});

test('explanation does not render when the alert type has no explanation', function (): void {
    $this->application()
        ->make(Translator::class)
        ->addNamespace('compass', sprintf('%s/%s', sys_get_temp_dir(), fake()->uuid()));

    $alertExplanation = $this->application()->make(AlertExplanation::class, ['identifier' => new SiteEndpointDown()->identifier()]);

    expect($alertExplanation->shouldRender())
        ->toBeFalse();
});

test('render is the alert explanation view', function (): void {
    $alertExplanation = $this->application()->make(AlertExplanation::class, ['identifier' => new SiteEndpointDown()->identifier()]);

    expect($alertExplanation->render()->name())
        ->toBe('compass::components.alert-explanation');
});
