<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Tests\Fixtures;

use Carbon\CarbonImmutable;
use Maarheeze\Compass\Collector\DependabotSecurityAlerts\CollectedDependabotSecurityAlert;
use Maarheeze\Compass\Collector\DependabotSecurityAlerts\DependabotSecurityAlertSeverity;
use Webmozart\Assert\Assert;

use function fake;
use function sprintf;

class CollectedDependabotSecurityAlertFactory
{
    public static function make(): CollectedDependabotSecurityAlert
    {
        $repositoryLookupKey = sprintf('%s/%s', fake()->slug(), fake()->slug());

        return new CollectedDependabotSecurityAlert(
            $repositoryLookupKey,
            sprintf('%s#%d', $repositoryLookupKey, fake()->unique()->numberBetween(1, 9999)),
            Assert::isInstanceOf(
                fake()->randomElement(DependabotSecurityAlertSeverity::cases()),
                DependabotSecurityAlertSeverity::class,
            ),
            sprintf('%s/%s', fake()->slug(), fake()->slug()),
            Assert::string(fake()->randomElement(['composer', 'npm'])),
            fake()->sentence(),
            fake()->url(),
            CarbonImmutable::parse(fake()->iso8601()),
        );
    }
}
