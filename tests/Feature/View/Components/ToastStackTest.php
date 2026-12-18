<?php

declare(strict_types=1);

use Maarheeze\Compass\View\Components\ToastStack;

test('render renders the toast stack view', function (): void {
    $toastStack = $this->application()->make(ToastStack::class);

    expect($toastStack->render()->name())
        ->toBe('compass::components.toast-stack');
});
