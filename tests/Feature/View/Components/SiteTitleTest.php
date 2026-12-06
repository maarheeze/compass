<?php

declare(strict_types=1);

use Maarheeze\Compass\Analyser\Deployment\DeploymentState;
use Maarheeze\Compass\Models\Deployment;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\View\Components\SiteTitle;

test('deployment state is the classified deployment state of the site', function (): void {
    $repository = Repository::factory()->create([
        'source_url' => fake()->url(),
        'last_commit_sha' => fake()->unique()->sha1(),
    ]);
    $site = Site::factory()->create([
        'repository_url' => $repository->source_url,
        'repository_branch' => $repository->default_branch,
        'auto_deploy' => false,
    ]);
    Deployment::factory()
        ->for($site)
        ->create(['commit_hash' => fake()->unique()->sha1()]);

    $siteTitle = $this->application()->make(SiteTitle::class, ['site' => $site]);

    expect($siteTitle->deploymentState)
        ->toBe(DeploymentState::BEHIND);
});

test('render renders the site title view', function (): void {
    $site = Site::factory()->create();

    $siteTitle = $this->application()->make(SiteTitle::class, ['site' => $site]);

    expect($siteTitle->render()->name())
        ->toBe('compass::components.site-title');
});
