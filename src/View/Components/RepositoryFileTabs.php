<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Maarheeze\Compass\Collector\RepositoryFile;
use Maarheeze\Compass\Models\Repository;

class RepositoryFileTabs extends Component
{
    public function __construct(
        public readonly Repository $repository,
        public readonly RepositoryFile $repositoryFile,
        private readonly ViewFactory $view,
    ) {
    }

    public function render(): View
    {
        return $this->view->make('compass::components.repository-file-tabs');
    }
}
