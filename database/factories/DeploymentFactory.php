<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Maarheeze\Compass\Collector\Sites\DeploymentStatus;
use Maarheeze\Compass\Models\Deployment;
use Maarheeze\Compass\Models\Site;

use function fake;

/**
 * @extends Factory<Deployment>
 */
class DeploymentFactory extends Factory
{
    /** @var class-string<Deployment> */
    protected $model = Deployment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'site_id' => Site::factory(),
            'status' => fake()->randomElement(DeploymentStatus::cases()),
            'commit_hash' => fake()->optional()->sha1(),
            'started_at' => fake()->dateTimeBetween('-2 months', '-1 month'),
            'ended_at' => fake()->optional()->dateTimeBetween('-1 month'),
        ];
    }
}
