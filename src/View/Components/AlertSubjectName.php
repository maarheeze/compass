<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\View\Component;
use Maarheeze\Compass\Alerts\AlertSubject;
use Webmozart\Assert\Assert;

use function html_entity_decode;
use function sprintf;
use function trim;

use const ENT_HTML5;
use const ENT_QUOTES;

class AlertSubjectName extends Component
{
    public function __construct(
        private readonly AlertSubject $alertSubject,
        private readonly ViewFactory $view,
    ) {
    }

    public function plainText(): string
    {
        return Str::squish(html_entity_decode($this->render()->toHtml(), ENT_QUOTES | ENT_HTML5));
    }

    public function render(): Htmlable
    {
        $alertSubjectModel = Assert::isInstanceOf($this->alertSubject, Model::class);
        $alertSubjectNameView = $this->view->make('compass::components.alert-subject-name', [
            'alertSubject' => $this->alertSubject,
            'alertSubjectView' => sprintf('compass::alert-subjects.%s', $alertSubjectModel->getMorphClass()),
        ]);

        return new HtmlString(trim($alertSubjectNameView->render()));
    }
}
