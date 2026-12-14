<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Dependabot;

use Maarheeze\Compass\Collections\DependabotUpdateEntryCollection;
use Maarheeze\Compass\Models\DependabotYml;
use Maarheeze\Compass\Models\Repository;

readonly class DependabotYmlSynchroniser
{
    public function delete(Repository $repository): void
    {
        $repository->dependabotYml()->delete();
    }

    public function store(
        Repository $repository,
        string $version,
        DependabotUpdateEntryCollection $dependabotUpdateEntries,
    ): void {
        DependabotYml::query()->updateOrCreate(['repository_id' => $repository->id], [
            'version' => $version,
            'update_entries' => $dependabotUpdateEntries,
            'is_readable' => true,
        ]);
    }

    public function storeUnreadable(Repository $repository, string $version): void
    {
        DependabotYml::query()->updateOrCreate(['repository_id' => $repository->id], [
            'version' => $version,
            'update_entries' => new DependabotUpdateEntryCollection(),
            'is_readable' => false,
        ]);
    }
}
