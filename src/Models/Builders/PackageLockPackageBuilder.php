<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models\Builders;

use Illuminate\Database\Eloquent\Builder;
use Maarheeze\Compass\Collections\PackageLockPackageCollection;
use Maarheeze\Compass\Models\PackageLockPackage;
use Maarheeze\Compass\Models\Repository;
use Webmozart\Assert\Assert;

/**
 * @extends Builder<PackageLockPackage>
 */
class PackageLockPackageBuilder extends Builder
{
    public function listed(): PackageLockPackageCollection
    {
        return Assert::isInstanceOf(
            $this->orderBy('name')->get(),
            PackageLockPackageCollection::class,
        );
    }

    public function named(string $packageName): self
    {
        return $this->where('name', $packageName);
    }

    public function ofRepository(Repository $repository): self
    {
        return $this->whereRelation('packageLock', 'repository_id', $repository->getKey());
    }

    public function versioned(string $version): self
    {
        return $this->where('version', $version);
    }
}
