<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collections;

use Illuminate\Support\Collection;
use Maarheeze\Compass\Collector\Dependabot\DependabotUpdateEntry;

/**
 * @extends Collection<int, DependabotUpdateEntry>
 */
class DependabotUpdateEntryCollection extends Collection
{
    /**
     * @return Collection<int, string>
     */
    public function packageEcosystems(): Collection
    {
        return $this->toBase()
            ->map(static function (DependabotUpdateEntry $dependabotUpdateEntry): string {
                return $dependabotUpdateEntry->packageEcosystem();
            })
            ->unique()
            ->values();
    }

    public function updateEntriesCoveringDefaultBranch(string $defaultBranch): self
    {
        return $this
            ->filter(static function (DependabotUpdateEntry $dependabotUpdateEntry) use ($defaultBranch): bool {
                return $dependabotUpdateEntry->coversDefaultBranch($defaultBranch);
            })
            ->values();
    }

    public function updateEntriesOfPackageEcosystem(string $packageEcosystem): self
    {
        return $this
            ->filter(static function (DependabotUpdateEntry $dependabotUpdateEntry) use ($packageEcosystem): bool {
                return $dependabotUpdateEntry->packageEcosystem() === $packageEcosystem;
            })
            ->values();
    }
}
