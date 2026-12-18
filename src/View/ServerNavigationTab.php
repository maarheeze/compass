<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View;

use Illuminate\Http\Request;
use Maarheeze\Compass\Http\RouteName;

use function array_map;

enum ServerNavigationTab: string
{
    case OVERVIEW = 'overview';
    case SITES = 'sites';

    public static function activeOn(Request $request): ?self
    {
        foreach (self::cases() as $serverNavigationTab) {
            if ($request->routeIs(...$serverNavigationTab->routeNames())) {
                return $serverNavigationTab;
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
            self::OVERVIEW => [RouteName::SERVER],
            self::SITES => [RouteName::SERVER_SITES],
        };
    }
}
