<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Analyser\Npm;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Maarheeze\Compass\Collections\PackageJsonPackageCollection;
use Maarheeze\Compass\Collections\PackageLockPackageCollection;
use Maarheeze\Compass\Models\Builders\PackageLockPackageBuilder;
use Maarheeze\Compass\Models\PackageJsonPackage;
use Maarheeze\Compass\Models\PackageLockPackage;

readonly class PackageUsageFinder
{
    public function find(string $packageName): PackageUsages
    {
        return new PackageUsages(
            $this->getLockedPackages($packageName),
            $this->getNamedPackages($packageName),
        );
    }

    public function findLockedPackagesOfVersion(string $packageName, string $version): PackageLockPackageCollection
    {
        $lockedPackages = $this
            ->getLockedPackageQuery($packageName)
            ->versioned($version)
            ->get();

        return $this->getLockedPackagesInRepositoryOrder($lockedPackages);
    }

    private function getLockedPackages(string $packageName): PackageLockPackageCollection
    {
        return $this->getLockedPackagesInRepositoryOrder($this->getLockedPackageQuery($packageName)->get());
    }

    private function getLockedPackageQuery(string $packageName): PackageLockPackageBuilder
    {
        return PackageLockPackage::query()
            ->named($packageName)
            ->with([
                'packageLock.repository.composerJson',
                'packageLock.repository.packageJson.packages' => static function (HasMany $requiredPackageQuery) use ($packageName): void {
                    $requiredPackageQuery->named($packageName);
                },
            ]);
    }

    private function getLockedPackagesInRepositoryOrder(
        PackageLockPackageCollection $lockedPackages,
    ): PackageLockPackageCollection {
        return $lockedPackages
            ->sortBy(static function (PackageLockPackage $lockedPackage): string {
                return $lockedPackage->packageLock->repository->name;
            })
            ->values();
    }

    private function getNamedPackages(string $packageName): PackageJsonPackageCollection
    {
        $namedPackages = PackageJsonPackage::query()
            ->with('packageJson.repository.composerJson')
            ->named($packageName)
            ->get();

        return $namedPackages
            ->sortBy(static function (PackageJsonPackage $namedPackage): string {
                return $namedPackage->packageJson->repository->name;
            })
            ->values();
    }
}
