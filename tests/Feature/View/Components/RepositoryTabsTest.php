<?php

declare(strict_types=1);

use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\View\Components\RepositoryTabs;

test('render renders the repository tabs view', function (): void {
    $repositoryTabs = $this->application()->make(RepositoryTabs::class, ['repository' => Repository::factory()->create()]);

    expect($repositoryTabs->render()->name())
        ->toBe('compass::components.repository-tabs');
});
