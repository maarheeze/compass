<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Maarheeze\Compass\Models\PackageJson;
use Maarheeze\Compass\Models\Repository;

use function fake;

/**
 * @extends Factory<PackageJson>
 */
class PackageJsonFactory extends Factory
{
    /** @var class-string<PackageJson> */
    protected $model = PackageJson::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'repository_id' => Repository::factory(),
            'version' => fake()->sha1(),
        ];
    }
}
