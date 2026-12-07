<?php

declare(strict_types=1);

use Maarheeze\Compass\Models\Deployment;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\View\Components\SiteLatestDeploymentFact;

test('undeployed commits url compares the deployed commit with the repository', function (): void {
    $repository = Repository::factory()->create([
        'source_url' => fake()->url(),
        'last_commit_sha' => fake()->unique()->sha1(),
    ]);
    $site = Site::factory()->create(['repository_url' => $repository->source_url]);
    $deployedCommitHash = fake()->unique()->sha1();
    Deployment::factory()
        ->for($site)
        ->create(['commit_hash' => $deployedCommitHash]);

    $siteLatestDeploymentFact = $this->application()->make(SiteLatestDeploymentFact::class, ['site' => $site]);

    expect($siteLatestDeploymentFact->undeployedCommitsUrl)
        ->toBe($repository->compareUrl($deployedCommitHash));
});

test('undeployed commits url is null when the deployed commit is the latest commit of the repository', function (): void {
    $repository = Repository::factory()->create(['source_url' => fake()->url()]);
    $site = Site::factory()->create(['repository_url' => $repository->source_url]);
    Deployment::factory()
        ->for($site)
        ->create(['commit_hash' => $repository->last_commit_sha]);

    $siteLatestDeploymentFact = $this->application()->make(SiteLatestDeploymentFact::class, ['site' => $site]);

    expect($siteLatestDeploymentFact->undeployedCommitsUrl)
        ->toBeNull();
});

test('a site without a deployment renders no latest deployment fact', function (): void {
    $site = Site::factory()->create();

    $siteLatestDeploymentFact = $this->application()->make(SiteLatestDeploymentFact::class, ['site' => $site]);

    expect($siteLatestDeploymentFact->shouldRender())
        ->toBeFalse();
});

test('render renders the site latest deployment fact view', function (): void {
    $site = Site::factory()->create();

    $siteLatestDeploymentFact = $this->application()->make(SiteLatestDeploymentFact::class, ['site' => $site]);

    expect($siteLatestDeploymentFact->render()->name())
        ->toBe('compass::components.site-latest-deployment-fact');
});
