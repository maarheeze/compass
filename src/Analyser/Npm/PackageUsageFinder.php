<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Analyser\Npm;

use Maarheeze\Compass\Collections\PackageJsonPackageCollection;
use Maarheeze\Compass\Models\PackageJsonPackage;

readonly class PackageUsageFinder
{
    public function find(string $packageName): PackageUsages
    {
        return new PackageUsages($this->getNamedPackages($packageName));
    }

    private function getNamedPackages(string $packageName): PackageJsonPackageCollection
    {
        $namedPackages = PackageJsonPackage::query()
            ->with('packageJson.repository')
            ->named($packageName)
            ->get();

        return $namedPackages
            ->sortBy(static function (PackageJsonPackage $namedPackage): string {
                return $namedPackage->packageJson->repository->name;
            })
            ->values();
    }
}
