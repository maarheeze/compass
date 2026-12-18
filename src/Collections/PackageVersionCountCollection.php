<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collections;

use Composer\Semver\Semver;
use Illuminate\Support\Collection;
use Maarheeze\Compass\Analyser\Composer\PackageVersionCount;

use function array_flip;

/**
 * @extends Collection<int, PackageVersionCount>
 */
class PackageVersionCountCollection extends Collection
{
    public function ofPackage(string $packageName): self
    {
        $versionCountsOfPackage = $this->filter(static function (PackageVersionCount $versionCount) use ($packageName): bool {
            return $versionCount->packageName === $packageName;
        });
        $versionsOfPackage = $versionCountsOfPackage
            ->toBase()
            ->map(static function (PackageVersionCount $versionCount): string {
                return $versionCount->version;
            })
            ->all();
        $versionPositions = array_flip(Semver::sort($versionsOfPackage));

        return $versionCountsOfPackage
            ->sortBy(static function (PackageVersionCount $versionCount) use ($versionPositions): int {
                return $versionPositions[$versionCount->version];
            })
            ->values();
    }
}
