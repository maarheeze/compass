<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http;

use Illuminate\Contracts\Translation\Translator;
use Maarheeze\Compass\Alerts\AlertHistoryEntryType;
use Maarheeze\Compass\Alerts\AlertType;
use Maarheeze\Compass\Collections\AlertTypeCollection;
use Maarheeze\Compass\Collections\FilterOptionCollection;
use Maarheeze\Compass\Models\Builders\AlertHistoryEntryBuilder;
use Maarheeze\Compass\Models\Repository;
use Maarheeze\Compass\Models\Server;
use Maarheeze\Compass\Models\Site;
use Maarheeze\Compass\View\Filter;
use Maarheeze\Compass\View\FilterOption;
use Webmozart\Assert\Assert;

readonly class AlertHistoryEntryFilter
{
    public const string ALERT_TYPE_PARAMETER = 'alert-type';
    public const string ENTRY_TYPE_PARAMETER = 'entry-type';
    public const string REPOSITORY_PARAMETER = 'repository';
    public const string SERVER_PARAMETER = 'server';
    public const string SITE_PARAMETER = 'site';

    public function __construct(
        public ?AlertType $alertType,
        public ?AlertHistoryEntryType $entryType,
        public Repository|Server|Site|null $subject,
    ) {
    }

    /**
     * @return array<string, string>
     */
    public static function alertTypeRouteParameters(AlertType $alertType): array
    {
        return [self::ALERT_TYPE_PARAMETER => $alertType->identifier()];
    }

    /**
     * @return array<string, string>
     */
    public static function entryTypeRouteParameters(AlertHistoryEntryType $entryType): array
    {
        return [self::ENTRY_TYPE_PARAMETER => $entryType->value];
    }

    /**
     * @return array<string, string>
     */
    public static function repositoryRouteParameters(Repository $repository): array
    {
        return [self::REPOSITORY_PARAMETER => $repository->id->toString()];
    }

    /**
     * @return array<string, string>
     */
    public static function serverRouteParameters(Server $server): array
    {
        return [self::SERVER_PARAMETER => $server->id->toString()];
    }

    /**
     * @return array<string, string>
     */
    public static function siteRouteParameters(Site $site): array
    {
        return [self::SITE_PARAMETER => $site->id->toString()];
    }

    public function alertHistoryEntries(AlertHistoryEntryBuilder $alertHistoryEntries): AlertHistoryEntryBuilder
    {
        return $this->alertHistoryEntriesOfEntryType(
            $this->alertHistoryEntriesOfAlertType($this->alertHistoryEntriesOfSubject($alertHistoryEntries)),
        );
    }

    public function alertTypesFilter(
        AlertHistoryEntryBuilder $alertHistoryEntries,
        AlertTypeCollection $alertTypes,
        Translator $translator,
    ): Filter {
        $alertHistoryEntriesOfSubjectAndEntryType = $this->alertHistoryEntriesOfEntryType(
            $this->alertHistoryEntriesOfSubject($alertHistoryEntries),
        );

        return new Filter(
            Assert::string($translator->get('compass::alert.alert_types')),
            [self::ALERT_TYPE_PARAMETER],
            $alertHistoryEntriesOfSubjectAndEntryType->alertTypeFilterOptions($alertTypes, $translator),
        );
    }

    public function entryTypesFilter(AlertHistoryEntryBuilder $alertHistoryEntries, Translator $translator): Filter
    {
        $alertHistoryEntriesOfSubjectAndAlertType = $this->alertHistoryEntriesOfAlertType(
            $this->alertHistoryEntriesOfSubject($alertHistoryEntries),
        );

        return new Filter(
            Assert::string($translator->get('compass::alert.entry_types')),
            [self::ENTRY_TYPE_PARAMETER],
            $alertHistoryEntriesOfSubjectAndAlertType->entryTypeFilterOptions($translator),
        );
    }

    public function subjectFilter(AlertHistoryEntryBuilder $alertHistoryEntries, Translator $translator): ?Filter
    {
        if ($this->subject === null) {
            return null;
        }

        return new Filter(
            Assert::string($translator->get('compass::alert.subject')),
            [self::REPOSITORY_PARAMETER, self::SERVER_PARAMETER, self::SITE_PARAMETER],
            new FilterOptionCollection([
                new FilterOption(
                    $this->subject->name,
                    $this->alertHistoryEntries($alertHistoryEntries)->count(),
                    $this->subjectRouteParameters($this->subject),
                    null,
                ),
            ]),
        );
    }

    private function alertHistoryEntriesOfAlertType(AlertHistoryEntryBuilder $alertHistoryEntries): AlertHistoryEntryBuilder
    {
        if ($this->alertType === null) {
            return $alertHistoryEntries;
        }

        return $alertHistoryEntries->ofAlertType($this->alertType);
    }

    private function alertHistoryEntriesOfEntryType(AlertHistoryEntryBuilder $alertHistoryEntries): AlertHistoryEntryBuilder
    {
        if ($this->entryType === null) {
            return $alertHistoryEntries;
        }

        return $alertHistoryEntries->ofType($this->entryType);
    }

    private function alertHistoryEntriesOfSubject(AlertHistoryEntryBuilder $alertHistoryEntries): AlertHistoryEntryBuilder
    {
        if ($this->subject === null) {
            return $alertHistoryEntries;
        }

        return $alertHistoryEntries->ofAlertsOf($this->subject);
    }

    /**
     * @return array<string, string>
     */
    private function subjectRouteParameters(Repository|Server|Site $subject): array
    {
        return match (true) {
            $subject instanceof Repository => self::repositoryRouteParameters($subject),
            $subject instanceof Server => self::serverRouteParameters($subject),
            $subject instanceof Site => self::siteRouteParameters($subject),
        };
    }
}
