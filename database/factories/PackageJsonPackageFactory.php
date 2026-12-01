<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Maarheeze\Compass\Collector\PackageSection;
use Maarheeze\Compass\Models\PackageJson;
use Maarheeze\Compass\Models\PackageJsonPackage;

use function fake;

/**
 * @extends Factory<PackageJsonPackage>
 */
class PackageJsonPackageFactory extends Factory
{
    /** @var class-string<PackageJsonPackage> */
    protected $model = PackageJsonPackage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'package_json_id' => PackageJson::factory(),
            'name' => fake()->slug(),
            'constraint' => fake()->numerify('^#.#'),
            'section' => fake()->randomElement(PackageSection::cases()),
        ];
    }
}
