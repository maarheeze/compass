<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components\Composer;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Maarheeze\Compass\Collections\PackageVersionCountCollection;

class PackageVersions extends Component
{
    /**
     * @param list<string> $packageNames
     */
    public function __construct(
        public readonly array $packageNames,
        public readonly PackageVersionCountCollection $packageVersionCounts,
        private readonly ViewFactory $view,
    ) {
    }

    public function render(): View
    {
        return $this->view->make('compass::components.composer.package-versions');
    }

    public function shouldRender(): bool
    {
        return $this->packageNames !== [];
    }
}
