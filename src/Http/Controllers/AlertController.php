<?php

declare(strict_types=1);

namespace Maarheeze\Compass\Http\Controllers;

use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Routing\Redirector;
use Maarheeze\Compass\Alerts\AlertAssigner;
use Maarheeze\Compass\Alerts\AlertConfirmation;
use Maarheeze\Compass\Alerts\AlertDoneMarker;
use Maarheeze\Compass\Alerts\AlertHistoryEntryType;
use Maarheeze\Compass\Alerts\AlertMuter;
use Maarheeze\Compass\Alerts\AlertReopener;
use Maarheeze\Compass\Alerts\AlertTypes;
use Maarheeze\Compass\Authentication\AuthenticatedUser;
use Maarheeze\Compass\Http\AlertHistoryEntryFilter;
use Maarheeze\Compass\Http\ItemsPerPage;
use Maarheeze\Compass\Http\Requests\AlertActionRequest;
use Maarheeze\Compass\Http\Requests\AlertHistoryEntryFilterRequest;
use Maarheeze\Compass\Http\Requests\AlertRowRequest;
use Maarheeze\Compass\Http\Requests\AssignAlertRequest;
use Maarheeze\Compass\Http\Requests\MarkAlertDoneRequest;
use Maarheeze\Compass\Http\Requests\MuteAlertRequest;
use Maarheeze\Compass\Http\Requests\ReopenAlertRequest;
use Maarheeze\Compass\Http\Requests\UnassignAlertRequest;
use Maarheeze\Compass\Http\Requests\UnmuteAlertRequest;
use Maarheeze\Compass\Http\RouteName;
use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\AlertHistoryEntry;
use Throwable;

readonly class AlertController
{
    public function __construct(
        private AlertAssigner $alertAssigner,
        private AlertConfirmation $alertConfirmation,
        private AlertDoneMarker $alertDoneMarker,
        private AlertMuter $alertMuter,
        private AlertReopener $alertReopener,
        private AlertTypes $alertTypes,
        private AuthenticatedUser $authenticatedUser,
        private ItemsPerPage $itemsPerPage,
        private Redirector $redirector,
        private ResponseFactory $responseFactory,
        private Translator $translator,
        private UrlGenerator $urlGenerator,
        private ViewFactory $view,
    ) {
    }

    /**
     * @throws Throwable
     */
    public function assign(Alert $alert, AssignAlertRequest $assignAlertRequest): RedirectResponse|Response
    {
        $this->alertAssigner->assignToMe($alert, $this->authenticatedUser->user());

        return $this->actionResponse(
            $assignAlertRequest,
            AlertHistoryEntryType::ASSIGNED,
            $this->redirector->route(RouteName::ALERT, $alert),
        );
    }

    public function details(Alert $alert): View
    {
        return $this->view->make('compass::components.alert-details', [
            'alert' => Alert::query()->shown($alert),
            'liveUrl' => $this->urlGenerator->route(RouteName::LIVE_ALERT_DETAILS->value, $alert),
        ]);
    }

    public function history(Alert $alert): View
    {
        return $this->view->make('compass::components.alert-history', [
            'historyEntries' => $alert->historyEntries()->listed(),
            'liveUrl' => $this->urlGenerator->route(RouteName::LIVE_ALERT_HISTORY->value, $alert),
        ]);
    }

    public function index(AlertHistoryEntryFilterRequest $alertHistoryEntryFilterRequest): View
    {
        $alertHistoryEntryFilter = $alertHistoryEntryFilterRequest->alertHistoryEntryFilter($this->alertTypes);

        return $this->view->make('compass::alerts.index', [
            'alertHistoryEntries' => $this->recentAlertHistoryEntries($alertHistoryEntryFilter),
            'alertTypesFilter' => $alertHistoryEntryFilter->alertTypesFilter(
                AlertHistoryEntry::query(),
                $this->alertTypes->alertTypes(),
                $this->translator,
            ),
            'entryTypesFilter' => $alertHistoryEntryFilter->entryTypesFilter(AlertHistoryEntry::query(), $this->translator),
            'recentAlertsLiveUrl' => $this->recentAlertsLiveUrl($alertHistoryEntryFilterRequest),
            'subjectFilter' => $alertHistoryEntryFilter->subjectFilter(AlertHistoryEntry::query(), $this->translator),
        ]);
    }

    /**
     * @throws Throwable
     */
    public function markDone(Alert $alert, MarkAlertDoneRequest $markAlertDoneRequest): RedirectResponse|Response
    {
        $this->alertDoneMarker->markDone($alert, $this->authenticatedUser->user());

        return $this->actionResponse(
            $markAlertDoneRequest,
            AlertHistoryEntryType::MARKED_DONE,
            $this->redirector->route(RouteName::DASHBOARD),
        );
    }

    /**
     * @throws Throwable
     */
    public function mute(Alert $alert, MuteAlertRequest $muteAlertRequest): RedirectResponse|Response
    {
        $this->alertMuter->mute($alert, $this->authenticatedUser->user());

        return $this->actionResponse(
            $muteAlertRequest,
            AlertHistoryEntryType::MUTED,
            $this->redirector->route(RouteName::ALERT, $alert),
        );
    }

    public function recent(AlertHistoryEntryFilterRequest $alertHistoryEntryFilterRequest): View
    {
        return $this->view->make('compass::components.recent-alerts', [
            'alertHistoryEntries' => $this->recentAlertHistoryEntries(
                $alertHistoryEntryFilterRequest->alertHistoryEntryFilter($this->alertTypes),
            ),
            'liveUrl' => $this->recentAlertsLiveUrl($alertHistoryEntryFilterRequest),
        ]);
    }

    /**
     * @throws Throwable
     */
    public function reopen(Alert $alert, ReopenAlertRequest $reopenAlertRequest): RedirectResponse|Response
    {
        $this->alertReopener->reopen($alert, $this->authenticatedUser->user());

        return $this->actionResponse(
            $reopenAlertRequest,
            AlertHistoryEntryType::REOPENED,
            $this->redirector->route(RouteName::ALERT, $alert),
        );
    }

    public function row(Alert $alert, AlertRowRequest $alertRowRequest): View
    {
        return $this->view->make('compass::components.alert-action-row', [
            'alert' => Alert::query()->shown($alert),
            'alertRowTarget' => $alertRowRequest->alertRowTarget(),
        ]);
    }

    public function show(Alert $alert): View
    {
        $shownAlert = Alert::query()->shown($alert);

        return $this->view->make('compass::alerts.show', [
            'alert' => $shownAlert,
            'detailsLiveUrl' => $this->urlGenerator->route(RouteName::LIVE_ALERT_DETAILS->value, $shownAlert),
            'historyEntries' => $shownAlert->historyEntries()->listed(),
            'historyLiveUrl' => $this->urlGenerator->route(RouteName::LIVE_ALERT_HISTORY->value, $shownAlert),
        ]);
    }

    /**
     * @throws Throwable
     */
    public function unassign(Alert $alert, UnassignAlertRequest $unassignAlertRequest): RedirectResponse|Response
    {
        $this->alertAssigner->unassign($alert, $this->authenticatedUser->user());

        return $this->actionResponse(
            $unassignAlertRequest,
            AlertHistoryEntryType::UNASSIGNED,
            $this->redirector->route(RouteName::ALERT, $alert),
        );
    }

    /**
     * @throws Throwable
     */
    public function unmute(Alert $alert, UnmuteAlertRequest $unmuteAlertRequest): RedirectResponse|Response
    {
        $this->alertMuter->unmute($alert, $this->authenticatedUser->user());

        return $this->actionResponse(
            $unmuteAlertRequest,
            AlertHistoryEntryType::UNMUTED,
            $this->redirector->route(RouteName::ALERT, $alert),
        );
    }

    private function actionResponse(
        AlertActionRequest $alertActionRequest,
        AlertHistoryEntryType $performedEntryType,
        RedirectResponse $redirectResponse,
    ): RedirectResponse|Response {
        if ($alertActionRequest->expectsJson()) {
            return $this->responseFactory->noContent();
        }

        $this->alertConfirmation->flash($performedEntryType);

        return $redirectResponse;
    }

    /**
     * @return LengthAwarePaginator<int, AlertHistoryEntry>
     */
    private function recentAlertHistoryEntries(AlertHistoryEntryFilter $alertHistoryEntryFilter): LengthAwarePaginator
    {
        return $alertHistoryEntryFilter
            ->alertHistoryEntries(AlertHistoryEntry::query())
            ->listedPage($this->itemsPerPage)
            ->withPath($this->urlGenerator->route(RouteName::ALERTS->value));
    }

    private function recentAlertsLiveUrl(AlertHistoryEntryFilterRequest $alertHistoryEntryFilterRequest): string
    {
        return $this->urlGenerator->route(
            RouteName::LIVE_RECENT_ALERTS->value,
            $alertHistoryEntryFilterRequest->query->all(),
        );
    }
}
