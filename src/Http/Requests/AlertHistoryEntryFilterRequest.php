<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Maarheeze\Compass\Alerts\AlertHistoryEntryType;
use Maarheeze\Compass\Alerts\AlertType;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Http\AlertHistoryEntryFilter;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Uuid\Uuid;
use Webmozart\Assert\Assert;

use function sprintf;

class AlertHistoryEntryFilterRequest extends FormRequest
{
    public function alertHistoryEntryFilter(AlertTypes $alertTypes): AlertHistoryEntryFilter
    {
        return new AlertHistoryEntryFilter($this->alertType($alertTypes), $this->entryType(), $this->subject());
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(AlertTypes $alertTypes): array
    {
        return [
            AlertHistoryEntryFilter::ALERT_TYPE_PARAMETER => [
                'nullable',
                Rule::in($alertTypes->identifiers()),
            ],
            AlertHistoryEntryFilter::ENTRY_TYPE_PARAMETER => [
                'nullable',
                Rule::enum(AlertHistoryEntryType::class),
            ],
            AlertHistoryEntryFilter::REPOSITORY_PARAMETER => [
                'nullable',
                'uuid',
                Rule::exists(Repository::class, 'id'),
            ],
            AlertHistoryEntryFilter::SERVER_PARAMETER => [
                'nullable',
                'uuid',
                Rule::exists(Server::class, 'id'),
                sprintf(
                    'prohibits:%s,%s',
                    AlertHistoryEntryFilter::REPOSITORY_PARAMETER,
                    AlertHistoryEntryFilter::SITE_PARAMETER,
                ),
            ],
            AlertHistoryEntryFilter::SITE_PARAMETER => [
                'nullable',
                'uuid',
                Rule::exists(Site::class, 'id'),
                sprintf('prohibits:%s', AlertHistoryEntryFilter::REPOSITORY_PARAMETER),
            ],
        ];
    }

    private function alertType(AlertTypes $alertTypes): ?AlertType
    {
        $alertTypeIdentifier = $this->validated(AlertHistoryEntryFilter::ALERT_TYPE_PARAMETER);

        if ($alertTypeIdentifier === null) {
            return null;
        }

        return $alertTypes->alertType(Assert::string($alertTypeIdentifier));
    }

    private function entryType(): ?AlertHistoryEntryType
    {
        $entryTypeValue = $this->validated(AlertHistoryEntryFilter::ENTRY_TYPE_PARAMETER);

        if ($entryTypeValue === null) {
            return null;
        }

        return AlertHistoryEntryType::from(Assert::string($entryTypeValue));
    }

    private function repository(): ?Repository
    {
        $repositoryId = $this->validated(AlertHistoryEntryFilter::REPOSITORY_PARAMETER);

        if ($repositoryId === null) {
            return null;
        }

        return Repository::query()
            ->whereKey(Uuid::fromString(Assert::string($repositoryId)))
            ->firstOrFail();
    }

    private function selectedServer(): ?Server
    {
        $serverId = $this->validated(AlertHistoryEntryFilter::SERVER_PARAMETER);

        if ($serverId === null) {
            return null;
        }

        return Server::query()
            ->whereKey(Uuid::fromString(Assert::string($serverId)))
            ->firstOrFail();
    }

    private function site(): ?Site
    {
        $siteId = $this->validated(AlertHistoryEntryFilter::SITE_PARAMETER);

        if ($siteId === null) {
            return null;
        }

        return Site::query()
            ->whereKey(Uuid::fromString(Assert::string($siteId)))
            ->firstOrFail();
    }

    private function subject(): Repository|Server|Site|null
    {
        $server = $this->selectedServer();

        if ($server !== null) {
            return $server;
        }

        $site = $this->site();

        if ($site !== null) {
            return $site;
        }

        return $this->repository();
    }
}
