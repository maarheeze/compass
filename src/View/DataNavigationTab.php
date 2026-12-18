<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View;

use Illuminate\Http\Request;
use Maarheeze\Compass\Http\RouteName;

use function array_map;

enum DataNavigationTab: string
{
    case DASHBOARD = 'dashboard';
    case ISSUES = 'issues';
    case PULL_REQUESTS = 'pull-requests';
    case REPOSITORIES = 'repositories';
    case SERVERS = 'servers';
    case SITES = 'sites';

    public static function activeOn(Request $request): ?self
    {
        foreach (self::cases() as $dataNavigationTab) {
            if ($request->routeIs(...$dataNavigationTab->routeNames())) {
                return $dataNavigationTab;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function routeNames(): array
    {
        return array_map(
            static function (RouteName $routeName): string {
                return $routeName->value;
            },
            $this->routes(),
        );
    }

    /**
     * @return list<RouteName>
     */
    private function routes(): array
    {
        return match ($this) {
            self::DASHBOARD => [RouteName::DASHBOARD],
            self::ISSUES => [RouteName::ISSUES],
            self::PULL_REQUESTS => [RouteName::PULL_REQUESTS],
            self::REPOSITORIES => [
                RouteName::REPOSITORIES,
                RouteName::REPOSITORY,
                RouteName::REPOSITORY_FILE,
                RouteName::REPOSITORY_FILES,
                RouteName::REPOSITORY_ISSUES,
                RouteName::REPOSITORY_PULL_REQUESTS,
                RouteName::REPOSITORY_SITES,
                RouteName::COMPOSER_PACKAGE,
                RouteName::NPM_PACKAGE,
            ],
            self::SERVERS => [RouteName::SERVERS, RouteName::SERVER],
            self::SITES => [
                RouteName::SITES,
                RouteName::SITE,
                RouteName::SITE_ENDPOINTS,
                RouteName::SITE_ENDPOINT_CHECKS,
                RouteName::SITE_SCHEDULED_TASKS,
                RouteName::SITE_CLIENT_SETTINGS_EDIT,
            ],
        };
    }
}
