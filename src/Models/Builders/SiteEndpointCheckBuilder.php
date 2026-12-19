<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Models\Builders;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder;
use Maarheeze\Compass\Collections\SiteEndpointCheckCollection;
use Maarheeze\Compass\Collector\SiteEndpoint\EndpointPath;
use Maarheeze\Compass\Collector\SiteEndpoint\SiteEndpointState;
use Maarheeze\Compass\Models\SiteEndpoint;
use Maarheeze\Compass\Models\SiteEndpointCheck;
use Webmozart\Assert\Assert;

use function array_filter;
use function array_values;

/**
 * @extends Builder<SiteEndpointCheck>
 */
class SiteEndpointCheckBuilder extends Builder
{
    public function createdBefore(CarbonImmutable $moment): self
    {
        return $this->where('created_at', '<', $moment);
    }

    public function down(): self
    {
        return $this->where('state', SiteEndpointState::DOWN);
    }

    public function failuresInARow(): self
    {
        return $this
            ->whereIn('state', $this->failedSiteEndpointStates())
            ->whereNotExists(
                SiteEndpointCheck::query()
                    ->from('compass_site_endpoint_checks', 'later_site_endpoint_checks')
                    ->whereColumn('later_site_endpoint_checks.site_id', 'compass_site_endpoint_checks.site_id')
                    ->whereColumn('later_site_endpoint_checks.path', 'compass_site_endpoint_checks.path')
                    ->whereNotIn('later_site_endpoint_checks.state', $this->failedSiteEndpointStates())
                    ->whereColumn('later_site_endpoint_checks.id', '>', 'compass_site_endpoint_checks.id'),
            );
    }

    public function inactive(): self
    {
        return $this
            ->latestPerPath()
            ->notReported();
    }

    public function latestPerPath(): self
    {
        return $this->whereNotExists(
            SiteEndpointCheck::query()
                ->from('compass_site_endpoint_checks', 'newer_site_endpoint_checks')
                ->whereColumn('newer_site_endpoint_checks.site_id', 'compass_site_endpoint_checks.site_id')
                ->whereColumn('newer_site_endpoint_checks.path', 'compass_site_endpoint_checks.path')
                ->whereColumn('newer_site_endpoint_checks.id', '>', 'compass_site_endpoint_checks.id'),
        );
    }

    public function listed(): SiteEndpointCheckCollection
    {
        return Assert::isInstanceOf(
            $this
                ->inactive()
                ->withOnlineSince()
                ->orderBy('path')
                ->get(),
            SiteEndpointCheckCollection::class,
        );
    }

    public function notReported(): self
    {
        return $this->whereNotExists($this->siteEndpointsOfCheck());
    }

    public function ofPath(EndpointPath $endpointPath): self
    {
        return $this->where('path', $endpointPath);
    }

    public function withOnlineSince(): self
    {
        return $this
            ->addSelect(['online_since' => $this->onlineSinceOfCheck()])
            ->withCasts(['online_since' => 'immutable_datetime']);
    }

    /**
     * @return Builder<SiteEndpointCheck>
     */
    private function checksNotUpAfterSuccessfulCheck(): Builder
    {
        return SiteEndpointCheck::query()
            ->from('compass_site_endpoint_checks', 'not_up_site_endpoint_checks')
            ->whereColumn('not_up_site_endpoint_checks.site_id', 'successful_site_endpoint_checks.site_id')
            ->whereColumn('not_up_site_endpoint_checks.path', 'successful_site_endpoint_checks.path')
            ->whereNot('not_up_site_endpoint_checks.state', SiteEndpointState::UP)
            ->whereColumn('not_up_site_endpoint_checks.id', '>', 'successful_site_endpoint_checks.id');
    }

    /**
     * @return array<int, SiteEndpointState>
     */
    private function failedSiteEndpointStates(): array
    {
        return array_values(array_filter(
            SiteEndpointState::cases(),
            static function (SiteEndpointState $siteEndpointState): bool {
                return $siteEndpointState->isFailure();
            },
        ));
    }

    /**
     * @return Builder<SiteEndpointCheck>
     */
    private function onlineSinceOfCheck(): Builder
    {
        return SiteEndpointCheck::query()
            ->from('compass_site_endpoint_checks', 'successful_site_endpoint_checks')
            ->select('successful_site_endpoint_checks.created_at')
            ->whereColumn('successful_site_endpoint_checks.site_id', 'compass_site_endpoint_checks.site_id')
            ->whereColumn('successful_site_endpoint_checks.path', 'compass_site_endpoint_checks.path')
            ->where('successful_site_endpoint_checks.state', SiteEndpointState::UP)
            ->whereNotExists($this->checksNotUpAfterSuccessfulCheck())
            ->orderBy('successful_site_endpoint_checks.id')
            ->limit(1);
    }

    /**
     * @return Builder<SiteEndpoint>
     */
    private function siteEndpointsOfCheck(): Builder
    {
        return SiteEndpoint::query()
            ->whereHas('siteReport', static function (QueryBuilder $siteReportQuery): void {
                $siteReportQuery->whereColumn('compass_site_reports.site_id', 'compass_site_endpoint_checks.site_id');
            })
            ->whereColumn('compass_site_endpoints.path', 'compass_site_endpoint_checks.path');
    }
}
