<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Composers;

use Illuminate\Contracts\View\View;
use Maarheeze\Compass\Alerts\AlertConfirmation;
use Maarheeze\Compass\Models\Run;

readonly class ToastStackComposer
{
    public function __construct(
        private AlertConfirmation $alertConfirmation,
    ) {
    }

    public function compose(View $view): void
    {
        $view->with([
            'confirmedEntryType' => $this->alertConfirmation->confirmedEntryType(),
            'runningRuns' => Run::query()
                ->running()
                ->latest()
                ->get(),
        ]);
    }
}
