<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View;

use Illuminate\Http\Request;
use Maarheeze\Compass\Http\RouteName;

use function array_map;

enum SiteNavigationTab: string
{
    case ENDPOINTS = 'endpoints';
    case OVERVIEW = 'overview';
    case SCHEDULED_TASKS = 'scheduled-tasks';

    public static function activeOn(Request $request): ?self
    {
        foreach (self::cases() as $siteNavigationTab) {
            if ($request->routeIs(...$siteNavigationTab->routeNames())) {
                return $siteNavigationTab;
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
            self::ENDPOINTS => [RouteName::SITE_ENDPOINTS, RouteName::SITE_ENDPOINT_CHECKS],
            self::OVERVIEW => [RouteName::SITE],
            self::SCHEDULED_TASKS => [RouteName::SITE_SCHEDULED_TASKS],
        };
    }
}
