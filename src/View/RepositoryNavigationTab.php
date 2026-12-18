<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View;

use Illuminate\Http\Request;
use Maarheeze\Compass\Http\RouteName;

use function array_map;

enum RepositoryNavigationTab: string
{
    case FILES = 'files';
    case ISSUES = 'issues';
    case OVERVIEW = 'overview';
    case PULL_REQUESTS = 'pull-requests';
    case SECURITY_ALERTS = 'security-alerts';
    case SITES = 'sites';

    public static function activeOn(Request $request): ?self
    {
        foreach (self::cases() as $repositoryNavigationTab) {
            if ($request->routeIs(...$repositoryNavigationTab->routeNames())) {
                return $repositoryNavigationTab;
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
            self::FILES => [RouteName::REPOSITORY_FILES, RouteName::REPOSITORY_FILE],
            self::ISSUES => [RouteName::REPOSITORY_ISSUES],
            self::OVERVIEW => [RouteName::REPOSITORY],
            self::PULL_REQUESTS => [RouteName::REPOSITORY_PULL_REQUESTS],
            self::SECURITY_ALERTS => [RouteName::REPOSITORY_SECURITY_ALERTS],
            self::SITES => [RouteName::REPOSITORY_SITES],
        };
    }
}
