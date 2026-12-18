<?php

declare(strict_types=1);

use Maarheeze\Compass\View\Components\Navigation;

test('render renders the navigation view', function (): void {
    $navigation = $this->application()->make(Navigation::class);

    expect($navigation->render()->name())
        ->toBe('compass::components.navigation');
});
