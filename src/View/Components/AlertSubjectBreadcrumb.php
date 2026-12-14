<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View\Components;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use LogicException;
use Maarheeze\Compass\Alerts\AlertSubject;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\SecurityAlert;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\ServerMonitor;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteEndpoint;
use Maarheeze\Compass\Models\SiteReport;
use Webmozart\Assert\Assert;

class AlertSubjectBreadcrumb extends Component
{
    public readonly string $subjectListLabel;
    public readonly string $subjectListUrl;

    public function __construct(
        public readonly AlertSubject $alertSubject,
        Translator $translator,
        UrlGenerator $urlGenerator,
        private readonly ViewFactory $view,
    ) {
        [$subjectListRouteName, $subjectListTranslationKey] = $this->subjectList($alertSubject);
        $this->subjectListLabel = Assert::string($translator->get($subjectListTranslationKey));
        $this->subjectListUrl = $urlGenerator->route($subjectListRouteName->value);
    }

    public function render(): View
    {
        return $this->view->make('compass::components.alert-subject-breadcrumb');
    }

    /**
     * @return array{RouteName, string}
     */
    private function subjectList(AlertSubject $alertSubject): array
    {
        return match (true) {
            $alertSubject instanceof Repository,
            $alertSubject instanceof SecurityAlert => [RouteName::REPOSITORIES, 'compass::navigation.repositories'],
            $alertSubject instanceof Server,
            $alertSubject instanceof ServerMonitor => [RouteName::SERVERS, 'compass::navigation.servers'],
            $alertSubject instanceof Site,
            $alertSubject instanceof SiteEndpoint,
            $alertSubject instanceof SiteReport => [RouteName::SITES, 'compass::navigation.sites'],
            default => throw new LogicException('alert subject without list'),
        };
    }
}
