<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Maarheeze\Compass\Models\Server;

use function fake;

/**
 * @extends Factory<Server>
 */
class ServerFactory extends Factory
{
    /** @var class-string<Server> */
    protected $model = Server::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'source' => fake()->slug(),
            'external_id' => fake()->unique()->numerify('#######'),
            'name' => fake()->unique()->slug(),
            'ip_address' => fake()->optional()->ipv4(),
            'operating_system' => fake()->optional()->numerify('Ubuntu ##.04'),
            'monitors_collected_at' => fake()->optional()->dateTime(),
        ];
    }
}
