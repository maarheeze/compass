<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models\Builders;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Maarheeze\Compass\Http\ItemsPerPage;
use Maarheeze\Compass\Models\Server;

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
}
