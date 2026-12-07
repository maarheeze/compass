<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Tests\Fixtures;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Collector\Sites\CollectedDeployment;
use Maarheeze\Compass\Collector\Sites\CollectedSite;
use Maarheeze\Compass\Collector\Sites\DeploymentStatus;
use Maarheeze\Compass\Models\Site;
use Webmozart\Assert\Assert;

use function fake;

class CollectedSiteFactory
{
    public static function forSite(Site $site): CollectedSite
    {
        return new CollectedSite(
            $site->external_id,
            $site->name,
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
    }

    public static function make(): CollectedSite
    {
        return self::withDeploymentStatus(Assert::isInstanceOf(fake()->randomElement(DeploymentStatus::cases()), DeploymentStatus::class));
    }

    public static function neverDeployed(): CollectedSite
    {
        return new CollectedSite(
            fake()->unique()->numerify('#######'),
            fake()->domainName(),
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
    }

    public static function onServer(string $serverExternalId): CollectedSite
    {
        return new CollectedSite(
            fake()->unique()->numerify('#######'),
            fake()->domainName(),
            fake()->url(),
            fake()->url(),
            fake()->numerify('8.#'),
            fake()->url(),
            fake()->word(),
            fake()->optional()->boolean(),
            $serverExternalId,
            fake()->slug(),
            fake()->ipv4(),
            fake()->optional()->numerify('Ubuntu ##.04'),
            null,
        );
    }

    public static function withDeploymentStatus(DeploymentStatus $deploymentStatus): CollectedSite
    {
        return new CollectedSite(
            fake()->unique()->numerify('#######'),
            fake()->domainName(),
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
            new CollectedDeployment(
                $deploymentStatus,
                fake()->sha1(),
                CarbonImmutable::parse(fake()->iso8601()),
                CarbonImmutable::parse(fake()->iso8601()),
            ),
        );
    }
}
