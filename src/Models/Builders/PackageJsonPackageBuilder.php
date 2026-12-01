<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models\Builders;

use Illuminate\Database\Eloquent\Builder;
use Maarheeze\Compass\Collections\PackageJsonPackageCollection;
use Maarheeze\Compass\Collector\PackageSection;
use Maarheeze\Compass\Models\PackageJsonPackage;
use Maarheeze\Compass\Models\Repository;
use Webmozart\Assert\Assert;

/**
 * @extends Builder<PackageJsonPackage>
 */
class PackageJsonPackageBuilder extends Builder
{
    public function development(): self
    {
        return $this->where('section', PackageSection::DEVELOPMENT);
    }

    public function listed(): PackageJsonPackageCollection
    {
        return Assert::isInstanceOf(
            $this->orderBy('name')->get(),
            PackageJsonPackageCollection::class,
        );
    }

    public function named(string $packageName): self
    {
        return $this->where('name', $packageName);
    }

    public function ofRepository(Repository $repository): self
    {
        return $this->whereRelation('packageJson', 'repository_id', $repository->getKey());
    }

    public function production(): self
    {
        return $this->where('section', PackageSection::PRODUCTION);
    }
}
