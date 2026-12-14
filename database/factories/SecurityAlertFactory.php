<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Maarheeze\Compass\Collector\SecurityAlerts\SecurityAlertSeverity;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\SecurityAlert;
use Maarheeze\Uuid\Uuid;

use function fake;
use function sprintf;

/**
 * @extends Factory<SecurityAlert>
 */
class SecurityAlertFactory extends Factory
{
    /** @var class-string<SecurityAlert> */
    protected $model = SecurityAlert::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'repository_id' => fake()->optional()->passthrough(Repository::factory()),
            'source' => fake()->slug(),
            'repository_lookup_key' => sprintf('%s/%s', fake()->slug(), fake()->slug()),
            'external_reference' => sprintf(
                '%s/%s#%d',
                fake()->slug(),
                fake()->slug(),
                fake()->unique()->numberBetween(1, 9999),
            ),
            'severity' => fake()->randomElement(SecurityAlertSeverity::cases()),
            'package_name' => sprintf('%s/%s', fake()->slug(), fake()->slug()),
            'ecosystem' => fake()->randomElement(['composer', 'npm']),
            'summary' => fake()->sentence(),
            'source_url' => fake()->url(),
            'opened_at' => fake()->dateTime(),
            'run_id' => Uuid::generate(),
            'collected_at' => fake()->dateTime(),
        ];
    }
}
