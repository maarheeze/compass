<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Collections;

use Composer\Semver\Semver;
use Illuminate\Database\Eloquent\Collection;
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
}
