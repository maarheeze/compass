<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collections;

use Composer\Semver\Semver;
use Illuminate\Database\Eloquent\Collection;
use Maarheeze\Compass\Http\SiteFilter;
use Maarheeze\Compass\Models\Site;
use Webmozart\Assert\Assert;

/**
 * @extends Collection<array-key, Site>
 */
class SiteCollection extends Collection
{
    public function lowestPhpVersion(): ?string
    {
        $phpVersions = [];

        foreach ($this as $site) {
            if ($site->php_version === null) {
                continue;
            }

            $phpVersions[] = $site->php_version;
        }

        if ($phpVersions === []) {
            return null;
        }

        return Assert::string(Semver::sort($phpVersions)[0]);
    }

    public function phpVersionFilterOptions(): FilterOptionCollection
    {
        $phpVersionFilterOptions = new FilterOptionCollection();

        foreach ($this as $site) {
            if ($site->php_version === null) {
                continue;
            }

            $phpVersionFilterOptions->countOption(
                $site->php_version,
                [SiteFilter::PHP_VERSION_PARAMETER => $site->php_version],
                null,
            );
        }

        return $phpVersionFilterOptions->sortedByLabelDescending();
    }

    public function serverFilterOptions(): FilterOptionCollection
    {
        $serverFilterOptions = new FilterOptionCollection();

        foreach ($this as $site) {
            $serverFilterOptions->countOption(
                $site->server->name,
                [SiteFilter::SERVER_PARAMETER => $site->server->name],
                null,
            );
        }

        return $serverFilterOptions->sortedByLabel();
    }
}
