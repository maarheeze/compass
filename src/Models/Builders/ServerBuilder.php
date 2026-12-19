<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models\Builders;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Maarheeze\Compass\Collections\FilterOptionCollection;
use Maarheeze\Compass\Http\ItemsPerPage;
use Maarheeze\Compass\Http\SiteFilter;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\View\FilterOption;

/**
 * @extends Builder<Server>
 */
class ServerBuilder extends Builder
{
    /**
     * @return LengthAwarePaginator<int, Server>
     */
    public function listedPage(ItemsPerPage $itemsPerPage): LengthAwarePaginator
    {
        return $this
            ->withCount('sites')
            ->orderBy('name')
            ->paginate($itemsPerPage->value)
            ->withQueryString();
    }

    public function ofSource(string $source): self
    {
        return $this->where('source', $source);
    }

    public function serverFilterOptions(SiteBuilder $sites): FilterOptionCollection
    {
        $sitesOfServer = static function (SiteBuilder $serverSites) use ($sites): void {
            $serverSites->mergeConstraintsFrom($sites);
        };
        $serversWithSites = $this
            ->whereHas('sites', $sitesOfServer)
            ->withCount(['sites' => $sitesOfServer])
            ->get();
        $serverFilterOptions = new FilterOptionCollection();

        foreach ($serversWithSites as $serverWithSites) {
            $serverFilterOptions->push(new FilterOption(
                $serverWithSites->name,
                $serverWithSites->sites_count,
                [SiteFilter::SERVER_PARAMETER => $serverWithSites->name],
                null,
            ));
        }

        return $serverFilterOptions->sortedByLabel();
    }
}
