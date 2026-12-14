<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http;

use Illuminate\Contracts\Routing\UrlGenerator;
use LogicException;
use Maarheeze\Compass\Alerts\AlertSubject;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\SecurityAlert;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\ServerMonitor;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\Models\SiteEndpoint;
use Maarheeze\Compass\Models\SiteReport;
use Webmozart\Assert\Assert;

readonly class AlertSubjectUrl
{
    public function __construct(
        private EndpointPathRouteParameter $endpointPathRouteParameter,
        private UrlGenerator $urlGenerator,
    ) {
    }

    public function subjectPageUrl(AlertSubject $alertSubject): string
    {
        return match (true) {
            $alertSubject instanceof Repository => $this->urlGenerator->route(RouteName::REPOSITORY->value, $alertSubject),
            $alertSubject instanceof SecurityAlert => $this->urlGenerator->route(
                RouteName::REPOSITORY->value,
                Assert::isInstanceOf($alertSubject->repository, Repository::class),
            ),
            $alertSubject instanceof Server => $this->urlGenerator->route(RouteName::SERVER->value, $alertSubject),
            $alertSubject instanceof ServerMonitor => $this->urlGenerator->route(RouteName::SERVER->value, $alertSubject->server),
            $alertSubject instanceof Site => $this->urlGenerator->route(RouteName::SITE->value, $alertSubject),
            $alertSubject instanceof SiteEndpoint => $this->urlGenerator->route(RouteName::SITE->value, $alertSubject->siteReport->site),
            $alertSubject instanceof SiteReport => $this->urlGenerator->route(RouteName::SITE->value, $alertSubject->site),
            default => throw new LogicException('alert subject without page'),
        };
    }

    public function url(AlertSubject $alertSubject): string
    {
        return match (true) {
            $alertSubject instanceof Repository => $this->urlGenerator->route(RouteName::REPOSITORY->value, $alertSubject),
            $alertSubject instanceof SecurityAlert => $this->urlGenerator->route(
                RouteName::REPOSITORY_SECURITY_ALERTS->value,
                Assert::isInstanceOf($alertSubject->repository, Repository::class),
            ),
            $alertSubject instanceof Server => $this->urlGenerator->route(RouteName::SERVER->value, $alertSubject),
            $alertSubject instanceof ServerMonitor => $this->urlGenerator->route(RouteName::SERVER->value, $alertSubject->server),
            $alertSubject instanceof Site => $this->urlGenerator->route(RouteName::SITE->value, $alertSubject),
            $alertSubject instanceof SiteEndpoint => $this->urlGenerator->route(RouteName::SITE_ENDPOINT_CHECKS->value, [
                $alertSubject->siteReport->site,
                $this->endpointPathRouteParameter->encode($alertSubject->path),
            ]),
            $alertSubject instanceof SiteReport => $this->urlGenerator->route(RouteName::SITE->value, $alertSubject->site),
            default => throw new LogicException('alert subject without url'),
        };
    }
}
