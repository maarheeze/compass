<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Analyser\Composer;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Maarheeze\Compass\Collections\ComposerJsonPackageCollection;
use Maarheeze\Compass\Collections\ComposerLockPackageCollection;
use Maarheeze\Compass\Models\Builders\ComposerLockPackageBuilder;
use Maarheeze\Compass\Models\ComposerJsonPackage;
use Maarheeze\Compass\Models\ComposerLockPackage;

readonly class PackageUsageFinder
{
    public function find(string $packageName): PackageUsages
    {
        return new PackageUsages(
            $this->findLockedPackages($packageName),
            $this->getRequiredPackages($packageName),
        );
    }

    public function findLockedPackagesOfVersion(string $packageName, string $version): ComposerLockPackageCollection
    {
        $lockedPackages = $this
            ->getLockedPackageQuery($packageName)
            ->versioned($version)
            ->get();

        return $this->getLockedPackagesInRepositoryOrder($lockedPackages);
    }

    private function findLockedPackages(string $packageName): ComposerLockPackageCollection
    {
        return $this->getLockedPackagesInRepositoryOrder($this->getLockedPackageQuery($packageName)->get());
    }

    private function getLockedPackageQuery(string $packageName): ComposerLockPackageBuilder
    {
        return ComposerLockPackage::query()
            ->named($packageName)
            ->with([
                'composerLock.repository.composerJson.packages' => static function (HasMany $requiredPackageQuery) use ($packageName): void {
                    $requiredPackageQuery->named($packageName);
                },
            ]);
    }

    private function getLockedPackagesInRepositoryOrder(
        ComposerLockPackageCollection $lockedPackages,
    ): ComposerLockPackageCollection {
        return $lockedPackages
            ->sortBy(static function (ComposerLockPackage $lockedPackage): string {
                return $lockedPackage->composerLock->repository->name;
            })
            ->values();
    }

    private function getRequiredPackages(string $packageName): ComposerJsonPackageCollection
    {
        $requiredPackages = ComposerJsonPackage::query()
            ->with('composerJson.repository.composerJson')
            ->named($packageName)
            ->get();

        return $requiredPackages
            ->sortBy(static function (ComposerJsonPackage $requiredPackage): string {
                return $requiredPackage->composerJson->repository->name;
            })
            ->values();
    }
}
