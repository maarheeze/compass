<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Maarheeze\Compass\Collections\DependabotUpdateEntryCollection;
use Maarheeze\Compass\Collector\Dependabot\DependabotUpdateEntry;
use Maarheeze\Compass\Models\DependabotYml;
use Maarheeze\Compass\Models\Repository;
use Webmozart\Assert\Assert;

use function fake;

/**
 * @extends Factory<DependabotYml>
 */
class DependabotYmlFactory extends Factory
{
    /** @var class-string<DependabotYml> */
    protected $model = DependabotYml::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'repository_id' => Repository::factory(),
            'version' => fake()->sha1(),
            'update_entries' => $this->dependabotUpdateEntries(
                Assert::string(fake()->randomElement(['composer', 'docker', 'github-actions', 'npm'])),
            ),
            'is_readable' => true,
        ];
    }

    public function updatingPackageEcosystem(string $packageEcosystem): static
    {
        return $this->state([
            'update_entries' => $this->dependabotUpdateEntries($packageEcosystem),
        ]);
    }

    private function dependabotUpdateEntries(string $packageEcosystem): DependabotUpdateEntryCollection
    {
        return new DependabotUpdateEntryCollection([
            new DependabotUpdateEntry([
                'package-ecosystem' => $packageEcosystem,
                'directory' => '/',
                'schedule' => [
                    'interval' => fake()->randomElement(['daily', 'weekly', 'monthly']),
                ],
            ]),
        ]);
    }
}
