<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collector\Npm\Lock;

use Illuminate\Database\ConnectionInterface;
use Maarheeze\Compass\Models\PackageLock;
use Maarheeze\Compass\Models\Repository;
use Throwable;

readonly class PackageLockSynchroniser
{
    public function __construct(
        private ConnectionInterface $connection,
    ) {
    }

    public function delete(Repository $repository): void
    {
        $repository->packageLock()->delete();
    }

    /**
     * @throws Throwable
     */
    public function store(Repository $repository, string $version, PackageLockSummary $packageLockSummary): void
    {
        $this->connection->transaction(static function () use ($repository, $version, $packageLockSummary): void {
            $packageLock = PackageLock::query()->updateOrCreate(['repository_id' => $repository->id], [
                'version' => $version,
            ]);

            $packageLock->packages()->delete();
            $packageLock->packages()->saveMany($packageLockSummary->lockedPackages);
        });
    }
}
