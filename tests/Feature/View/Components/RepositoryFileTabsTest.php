<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\RepositoryFile;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\View\Components\RepositoryFileTabs;

test('render renders the repository file tabs view', function (): void {
    $repositoryFileTabs = $this->application()->make(RepositoryFileTabs::class, [
        'repository' => Repository::factory()->create(),
        'repositoryFile' => fake()->randomElement(RepositoryFile::cases()),
    ]);

    expect($repositoryFileTabs->render()->name())
        ->toBe('compass::components.repository-file-tabs');
});
