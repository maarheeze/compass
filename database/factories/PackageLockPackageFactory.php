<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Maarheeze\Compass\Collector\PackageSection;
use Maarheeze\Compass\Models\PackageLock;
use Maarheeze\Compass\Models\PackageLockPackage;

use function fake;

/**
 * @extends Factory<PackageLockPackage>
 */
class PackageLockPackageFactory extends Factory
{
    /** @var class-string<PackageLockPackage> */
    protected $model = PackageLockPackage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'package_lock_id' => PackageLock::factory(),
            'name' => fake()->slug(),
            'version' => fake()->numerify('#.#.#'),
            'section' => fake()->randomElement(PackageSection::cases()),
        ];
    }
}
