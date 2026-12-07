<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Collections\CollectedSiteCollection;
use Maarheeze\Compass\Collector\Sites\CollectedDeployment;
use Maarheeze\Compass\Collector\Sites\CollectedSite;
use Maarheeze\Compass\Collector\Sites\SiteSynchroniser;
use Maarheeze\Compass\Models\Deployment;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Tests\Fixtures\CollectedSiteFactory;
use Maarheeze\Uuid\Uuid;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;
use Webmozart\Assert\Assert;

test('store sites creates a site for a new collected site', function (): void {
    $collectedSite = CollectedSiteFactory::make();
    $source = fake()->slug();
    $autoDeployGraceMinutes = fake()->numberBetween(1, 60);
    $runId = Uuid::generate();

    $siteSynchroniser = $this->application()->make(SiteSynchroniser::class);
    $siteSynchroniser->storeSites(
        new CollectedSiteCollection([$collectedSite]),
        $source,
        $autoDeployGraceMinutes,
        $runId,
    );

    $this->assertDatabaseHas(Site::class, [
        'source' => $source,
        'external_id' => $collectedSite->externalId,
        'name' => $collectedSite->name,
        'url' => $collectedSite->url,
        'source_url' => $collectedSite->sourceUrl,
        'php_version' => $collectedSite->phpVersion,
        'repository_url' => $collectedSite->repositoryUrl,
        'repository_branch' => $collectedSite->repositoryBranch,
        'auto_deploy' => $collectedSite->autoDeploy,
        'auto_deploy_grace_minutes' => $autoDeployGraceMinutes,
        'run_id' => $runId,
    ]);
});

test('store sites stamps a site with the moment it was collected', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $collectedSite = CollectedSiteFactory::make();
    $source = fake()->slug();

    $siteSynchroniser = $this->application()->make(SiteSynchroniser::class);
    $siteSynchroniser->storeSites(
        new CollectedSiteCollection([$collectedSite]),
        $source,
        fake()->numberBetween(1, 60),
        Uuid::generate(),
    );

    $this->assertDatabaseHas(Site::class, [
        'source' => $source,
        'external_id' => $collectedSite->externalId,
        'collected_at' => $now,
    ]);
});

test('store sites stores the latest deployment of a collected site', function (): void {
    $collectedSite = CollectedSiteFactory::make();
    $latestDeployment = Assert::isInstanceOf($collectedSite->latestDeployment, CollectedDeployment::class);

    $siteSynchroniser = $this->application()->make(SiteSynchroniser::class);
    $siteSynchroniser->storeSites(
        new CollectedSiteCollection([$collectedSite]),
        fake()->slug(),
        fake()->numberBetween(1, 60),
        Uuid::generate(),
    );

    $this->assertDatabaseHas(Deployment::class, [
        'status' => $latestDeployment->status,
        'commit_hash' => $latestDeployment->commitHash,
        'started_at' => $latestDeployment->startedAt,
        'ended_at' => $latestDeployment->endedAt,
    ]);
});

test('store sites stores no deployment for a collected site that was never deployed', function (): void {
    $collectedSite = CollectedSiteFactory::neverDeployed();

    $siteSynchroniser = $this->application()->make(SiteSynchroniser::class);
    $siteSynchroniser->storeSites(
        new CollectedSiteCollection([$collectedSite]),
        fake()->slug(),
        fake()->numberBetween(1, 60),
        Uuid::generate(),
    );

    $this->assertDatabaseEmpty(Deployment::class);
});

test('store sites updates the name of a known site', function (): void {
    $site = Site::factory()->create(['name' => fake()->unique()->domainName()]);
    $renamedCollectedSite = new CollectedSite(
        $site->external_id,
        fake()->unique()->domainName(),
        fake()->url(),
        fake()->url(),
        fake()->numerify('8.#'),
        fake()->url(),
        fake()->word(),
        fake()->optional()->boolean(),
        fake()->numerify('####'),
        fake()->slug(),
        fake()->ipv4(),
        fake()->optional()->numerify('Ubuntu ##.04'),
        null,
    );

    $siteSynchroniser = $this->application()->make(SiteSynchroniser::class);
    $siteSynchroniser->storeSites(
        new CollectedSiteCollection([$renamedCollectedSite]),
        $site->source,
        fake()->numberBetween(1, 60),
        Uuid::generate(),
    );

    $this->assertDatabaseHas(Site::class, [
        'id' => $site->id,
        'name' => $renamedCollectedSite->name,
    ]);
});

test('store sites clears the missing marks of a known site', function (): void {
    $site = Site::factory()->create([
        'missing_at' => fake()->dateTime(),
        'missing_ignored_at' => fake()->dateTime(),
    ]);
    $collectedSite = CollectedSiteFactory::forSite($site);

    $siteSynchroniser = $this->application()->make(SiteSynchroniser::class);
    $siteSynchroniser->storeSites(
        new CollectedSiteCollection([$collectedSite]),
        $site->source,
        fake()->numberBetween(1, 60),
        Uuid::generate(),
    );

    $this->assertDatabaseHas(Site::class, [
        'id' => $site->id,
        'missing_at' => null,
        'missing_ignored_at' => null,
    ]);
});

test('store sites creates a site for a known external id of another source', function (): void {
    $site = Site::factory()->create(['source' => fake()->unique()->slug()]);
    $collectedSite = CollectedSiteFactory::forSite($site);
    $otherSource = fake()->unique()->slug();

    $siteSynchroniser = $this->application()->make(SiteSynchroniser::class);
    $siteSynchroniser->storeSites(
        new CollectedSiteCollection([$collectedSite]),
        $otherSource,
        fake()->numberBetween(1, 60),
        Uuid::generate(),
    );

    $this->assertDatabaseHas(Site::class, [
        'source' => $otherSource,
        'external_id' => $site->external_id,
    ]);
});

test('mark uncollected missing marks a site of another run missing now', function (): void {
    $now = CarbonImmutable::parse(fake()->iso8601());
    $this->application()->instance(ClockInterface::class, new MockClock($now));
    $site = Site::factory()->create();

    $siteSynchroniser = $this->application()->make(SiteSynchroniser::class);
    $siteSynchroniser->markUncollectedMissing($site->source, Uuid::generate());

    $this->assertDatabaseHas(Site::class, [
        'id' => $site->id,
        'missing_at' => $now,
    ]);
});

test('mark uncollected missing keeps the moment a site went missing', function (): void {
    $missingAt = fake()->dateTime();
    $site = Site::factory()->create(['missing_at' => $missingAt]);

    $siteSynchroniser = $this->application()->make(SiteSynchroniser::class);
    $siteSynchroniser->markUncollectedMissing($site->source, Uuid::generate());

    $this->assertDatabaseHas(Site::class, [
        'id' => $site->id,
        'missing_at' => $missingAt,
    ]);
});

test('mark uncollected missing leaves a site of the run unmarked', function (): void {
    $runId = Uuid::generate();
    $site = Site::factory()->create(['run_id' => $runId]);

    $siteSynchroniser = $this->application()->make(SiteSynchroniser::class);
    $siteSynchroniser->markUncollectedMissing($site->source, $runId);

    $this->assertDatabaseHas(Site::class, [
        'id' => $site->id,
        'missing_at' => null,
    ]);
});

test('mark uncollected missing leaves a site of another source unmarked', function (): void {
    $site = Site::factory()->create(['source' => fake()->unique()->slug()]);

    $siteSynchroniser = $this->application()->make(SiteSynchroniser::class);
    $siteSynchroniser->markUncollectedMissing(fake()->unique()->slug(), Uuid::generate());

    $this->assertDatabaseHas(Site::class, [
        'id' => $site->id,
        'missing_at' => null,
    ]);
});

test('store sites links a site to the server of its collected site', function (): void {
    $collectedSite = CollectedSiteFactory::make();
    $source = fake()->slug();

    $siteSynchroniser = $this->application()->make(SiteSynchroniser::class);
    $siteSynchroniser->storeSites(
        new CollectedSiteCollection([$collectedSite]),
        $source,
        fake()->numberBetween(1, 60),
        Uuid::generate(),
    );

    $server = Server::query()
        ->where('source', $source)
        ->where('external_id', $collectedSite->serverExternalId)
        ->sole();
    $this->assertDatabaseHas(Site::class, [
        'source' => $source,
        'external_id' => $collectedSite->externalId,
        'server_id' => $server->id,
    ]);
});
