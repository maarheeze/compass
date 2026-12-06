<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Maarheeze\Compass\Collector\SiteProcesses\QueueWorkerState;
use Maarheeze\Compass\Models\Deployment;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Uuid\Uuid;

use function fake;

/**
 * @extends Factory<Site>
 */
class SiteFactory extends Factory
{
    /** @var class-string<Site> */
    protected $model = Site::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'source' => fake()->slug(),
            'external_id' => fake()->unique()->numerify('#######'),
            'name' => fake()->domainName(),
            'url' => fake()->url(),
            'source_url' => fake()->optional()->url(),
            'php_version' => fake()->optional()->numerify('php8#'),
            'repository_url' => fake()->optional()->url(),
            'repository_branch' => fake()->optional()->word(),
            'auto_deploy' => fake()->optional()->boolean(),
            'auto_deploy_grace_minutes' => fake()->numberBetween(1, 60),
            'server_id' => Server::factory(),
            'queue_worker_state' => fake()->optional()->randomElement(QueueWorkerState::cases()),
            'processes_collected_at' => fake()->optional()->dateTime(),
            'run_id' => Uuid::generate(),
            'collected_at' => fake()->dateTime(),
        ];
    }

    public function deployed(): static
    {
        return $this->has(Deployment::factory(), 'latestDeployment');
    }
}
