<?php

declare(strict_types=1);

namespace Maarheeze\Compass\View;

use Illuminate\Http\Request;
use Maarheeze\Compass\Http\RouteName;

use function array_map;

enum OperationNavigationTab: string
{
    case FAILED_JOBS = 'failed-jobs';
    case RUNS = 'runs';

    public static function activeOn(Request $request): ?self
    {
        foreach (self::cases() as $operationNavigationTab) {
            if ($request->routeIs(...$operationNavigationTab->routeNames())) {
                return $operationNavigationTab;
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
            self::FAILED_JOBS => [RouteName::FAILED_JOBS],
            self::RUNS => [RouteName::RUNS],
        };
    }
}
