<?php

declare(strict_types=1);

use Maarheeze\Compass\View\Components\NavigationAlertButton;

test('render renders the navigation alert button view', function (): void {
    $navigationAlertButton = $this->application()->make(NavigationAlertButton::class);

    expect($navigationAlertButton->render()->name())
        ->toBe('compass::components.navigation-alert-button');
});
