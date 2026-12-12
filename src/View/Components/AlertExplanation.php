<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\View\Component;
use Maarheeze\Compass\Alerts\AlertExplanations;
use Maarheeze\Compass\Alerts\AlertTypes;

class AlertExplanation extends Component
{
    public readonly ?HtmlString $explanationHtml;

    public function __construct(
        string $identifier,
        AlertExplanations $alertExplanations,
        AlertTypes $alertTypes,
        private readonly ViewFactory $view,
    ) {
        $explanation = $alertExplanations->explanation($alertTypes->alertType($identifier));
        $this->explanationHtml = $explanation === null ? null : new HtmlString(Str::markdown($explanation));
    }

    public function render(): View
    {
        return $this->view->make('compass::components.alert-explanation');
    }

    public function shouldRender(): bool
    {
        return $this->explanationHtml !== null;
    }
}
