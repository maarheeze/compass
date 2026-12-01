<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Npm\Json;

use Illuminate\Database\ConnectionInterface;
use Maarheeze\Compass\Models\PackageJson;
use Maarheeze\Compass\Models\Repository;
use Throwable;

readonly class PackageJsonSynchroniser
{
    public function __construct(
        private ConnectionInterface $connection,
    ) {
    }

    public function delete(Repository $repository): void
    {
        $repository->packageJson()->delete();
    }

    /**
     * @throws Throwable
     */
    public function store(Repository $repository, string $version, PackageJsonSummary $packageJsonSummary): void
    {
        $this->connection->transaction(static function () use ($repository, $version, $packageJsonSummary): void {
            $packageJson = PackageJson::query()->updateOrCreate(['repository_id' => $repository->id], [
                'version' => $version,
            ]);

            $packageJson->packages()->delete();
            $packageJson->packages()->saveMany($packageJsonSummary->packages);
        });
    }
}
