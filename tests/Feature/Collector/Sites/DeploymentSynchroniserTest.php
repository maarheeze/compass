<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\CollectedSiteCollection;
use Maarheeze\Compass\Collector\Sites\CollectedDeployment;
use Maarheeze\Compass\Collector\Sites\DeploymentSynchroniser;
use Maarheeze\Compass\Models\Deployment;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Tests\Fixtures\CollectedSiteFactory;
use Webmozart\Assert\Assert;

test('store latest deployments replaces the deployment of a site with its latest one', function (): void {
    $collectedSite = CollectedSiteFactory::make();
    $latestDeployment = Assert::isInstanceOf($collectedSite->latestDeployment, CollectedDeployment::class);
    $site = Site::factory()->create(['external_id' => $collectedSite->externalId]);
    Deployment::factory()
        ->for($site)
        ->create();

    $deploymentSynchroniser = $this->application()->make(DeploymentSynchroniser::class);
    $deploymentSynchroniser->storeLatestDeployments(new CollectedSiteCollection([$collectedSite]), $site->source);

    $this->assertDatabaseHas(Deployment::class, [
        'site_id' => $site->id,
        'status' => $latestDeployment->status,
        'commit_hash' => $latestDeployment->commitHash,
        'started_at' => $latestDeployment->startedAt,
        'ended_at' => $latestDeployment->endedAt,
    ]);
});

test('store latest deployments deletes the deployment of a site handed over without one', function (): void {
    $site = Site::factory()
        ->deployed()
        ->create();

    $deploymentSynchroniser = $this->application()->make(DeploymentSynchroniser::class);
    $deploymentSynchroniser->storeLatestDeployments(
        new CollectedSiteCollection([CollectedSiteFactory::forSite($site)]),
        $site->source,
    );

    $this->assertDatabaseMissing(Deployment::class, ['site_id' => $site->id]);
});
