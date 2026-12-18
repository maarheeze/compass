const relativeTimeRefreshInMilliseconds = 60000;
const secondsPerRelativeTimeUnit = [
    ['year', 31536000],
    ['month', 2592000],
    ['week', 604800],
    ['day', 86400],
    ['hour', 3600],
    ['minute', 60],
    ['second', 1],
];
const toastLifetimeInMilliseconds = 5000;
const toastLimit = 5;

function closeLater(toast) {
    if (toast.hasAttribute('data-compass-toast-stays-open')) {
        return;
    }

    setTimeout(() => toast.remove(), toastLifetimeInMilliseconds);
}

function toastFromHtml(toastHtml) {
    const template = document.createElement('template');
    template.innerHTML = toastHtml.trim();

    return template.content.firstElementChild;
}

function showToast(toastStack, toastHtml) {
    const toast = toastFromHtml(toastHtml);
    const toastId = toast.getAttribute('data-compass-toast-id');
    const shownToast = toastId === null
        ? null
        : toastStack.querySelector(`[data-compass-toast-id="${toastId}"]`);

    if (shownToast === null) {
        toastStack.prepend(toast);
    } else {
        shownToast.replaceWith(toast);
    }

    while (toastStack.children.length > toastLimit) {
        toastStack.lastElementChild.remove();
    }

    closeLater(toast);
}

function relativeTime(dateTime, relativeTimeFormat) {
    const secondsFromNow = Math.round((dateTime.getTime() - Date.now()) / 1000);

    for (const [unit, secondsPerUnit] of secondsPerRelativeTimeUnit) {
        if (Math.abs(secondsFromNow) >= secondsPerUnit) {
            return relativeTimeFormat.format(Math.trunc(secondsFromNow / secondsPerUnit), unit);
        }
    }

    return relativeTimeFormat.format(0, 'second');
}

function refreshRelativeTimes() {
    const relativeTimeFormat = new Intl.RelativeTimeFormat(document.documentElement.lang, { numeric: 'always' });

    document.querySelectorAll('[data-compass-relative-time]').forEach((time) => {
        time.textContent = relativeTime(new Date(time.getAttribute('datetime')), relativeTimeFormat);
    });
}

const liveEventKinds = { 'alert-changed': 'alerts', 'run-status-changed': 'runs' };

const heldLiveRegions = new WeakMap();
let isRefreshing = false;
const pendingEventKinds = new Set();
let sendingActionCount = 0;
let startedActionCount = 0;

function keepCollapsibleToggles(liveRegion, refreshedLiveRegion) {
    const refreshedUnnamedToggles = refreshedLiveRegion.querySelectorAll('[data-compass-collapsible-toggle=""]');

    liveRegion.querySelectorAll('[data-compass-collapsible-toggle=""]').forEach((toggle, index) => {
        if (refreshedUnnamedToggles[index] !== undefined) {
            refreshedUnnamedToggles[index].checked = toggle.checked;
        }
    });

    liveRegion.querySelectorAll('[data-compass-collapsible-toggle]:not([data-compass-collapsible-toggle=""])').forEach((toggle) => {
        const toggleName = toggle.getAttribute('data-compass-collapsible-toggle');
        const refreshedToggle = refreshedLiveRegion.querySelector(`[data-compass-collapsible-toggle="${toggleName}"]`);

        if (refreshedToggle !== null) {
            refreshedToggle.checked = toggle.checked;
        }
    });
}

function liveEventKind(eventName) {
    return liveEventKinds[eventName.replace(/^\./, '')] ?? null;
}

function followsAnyEventKind(liveRegion, eventKinds) {
    const followedEventKinds = (liveRegion.getAttribute('data-compass-live-events') ?? '').split(' ');

    return eventKinds.has(null) || followedEventKinds.some((followedEventKind) => eventKinds.has(followedEventKind));
}

function isInUse(liveRegion) {
    return liveRegion.matches(':hover') || liveRegion.contains(document.activeElement);
}

function swapLiveRegion(liveRegion, refreshedLiveRegion) {
    keepCollapsibleToggles(liveRegion, refreshedLiveRegion);
    liveRegion.replaceWith(refreshedLiveRegion);
}

function releaseHeldLiveRegion(liveRegion) {
    const heldLiveRegion = heldLiveRegions.get(liveRegion);

    if (heldLiveRegion === undefined || isInUse(liveRegion)) {
        return;
    }

    heldLiveRegions.delete(liveRegion);
    swapLiveRegion(liveRegion, heldLiveRegion);
    refreshRelativeTimes();
}

function holdLiveRegion(liveRegion, refreshedLiveRegion) {
    if (!heldLiveRegions.has(liveRegion)) {
        liveRegion.addEventListener('mouseleave', () => releaseHeldLiveRegion(liveRegion));
        liveRegion.addEventListener('focusout', () => setTimeout(() => releaseHeldLiveRegion(liveRegion)));
    }

    heldLiveRegions.set(liveRegion, refreshedLiveRegion);
}

function replaceLiveRegion(liveRegion, refreshedDocument) {
    const liveRegionName = liveRegion.getAttribute('data-compass-live-region');
    const refreshedLiveRegion = refreshedDocument.querySelector(`[data-compass-live-region="${liveRegionName}"]`);

    if (refreshedLiveRegion === null) {
        return;
    }

    if (isInUse(liveRegion)) {
        holdLiveRegion(liveRegion, refreshedLiveRegion);
    } else {
        swapLiveRegion(liveRegion, refreshedLiveRegion);
    }
}

async function fetchDocument(url) {
    const response = await fetch(url, { headers: { Accept: 'text/html' } });

    return new DOMParser().parseFromString(await response.text(), 'text/html');
}

function liveRegionRefreshes(eventKinds) {
    const liveRegions = [...document.querySelectorAll('[data-compass-live-region]')];
    const liveRegionsOfPage = liveRegions.filter((liveRegion) => !liveRegion.hasAttribute('data-compass-live-url'));
    const liveRegionRefreshes = liveRegions
        .filter((liveRegion) => liveRegion.hasAttribute('data-compass-live-url') && followsAnyEventKind(liveRegion, eventKinds))
        .map((liveRegion) => ({ liveRegions: [liveRegion], url: liveRegion.getAttribute('data-compass-live-url') }));

    if (liveRegionsOfPage.length > 0) {
        liveRegionRefreshes.push({ liveRegions: liveRegionsOfPage, url: window.location.href });
    }

    return liveRegionRefreshes;
}

async function refreshLiveRegions(eventKinds) {
    if (isRefreshing || sendingActionCount > 0) {
        eventKinds.forEach((eventKind) => pendingEventKinds.add(eventKind));

        return;
    }

    isRefreshing = true;

    const startedActionCountBeforeFetch = startedActionCount;

    try {
        const refreshes = liveRegionRefreshes(eventKinds);
        const refreshedDocuments = await Promise.all(refreshes.map((refresh) => fetchDocument(refresh.url)));

        if (startedActionCount === startedActionCountBeforeFetch) {
            refreshes.forEach((refresh, index) => {
                refresh.liveRegions.forEach((liveRegion) => replaceLiveRegion(liveRegion, refreshedDocuments[index]));
            });

            refreshRelativeTimes();
        } else {
            eventKinds.forEach((eventKind) => pendingEventKinds.add(eventKind));
        }
    } finally {
        isRefreshing = false;
    }

    await refreshIfPending();
}

async function refreshIfPending() {
    if (pendingEventKinds.size > 0 && !isRefreshing && sendingActionCount === 0) {
        const eventKinds = new Set(pendingEventKinds);

        pendingEventKinds.clear();

        await refreshLiveRegions(eventKinds);
    }
}

function applyEffect(form) {
    const effect = form.getAttribute('data-compass-sends-without-refresh');
    const actionRow = form.closest('[data-compass-action-row]');

    if (effect === 'remove') {
        actionRow.remove();
    } else if (effect === 'replace') {
        actionRow.replaceWith(form.querySelector('[data-compass-replacement-row]').content.cloneNode(true));
        refreshRelativeTimes();
    }
}

function showActionFailedToast(toastStack) {
    const actionFailedToast = document.querySelector('[data-compass-action-failed-toast]');

    showToast(toastStack, actionFailedToast.innerHTML);
}

async function sendWithoutRefresh(form, toastStack) {
    const request = {
        method: form.method,
        body: new FormData(form),
        headers: { Accept: 'application/json' },
    };

    applyEffect(form);

    startedActionCount += 1;
    sendingActionCount += 1;

    try {
        const response = await fetch(form.action, request);

        if (response.ok) {
            pendingEventKinds.add(null);
        } else {
            showActionFailedToast(toastStack);
        }
    } catch {
        showActionFailedToast(toastStack);
    } finally {
        sendingActionCount -= 1;
    }

    await refreshIfPending();
}

function listen(toastStack) {
    const header = document.querySelector('[data-compass-channel]');

    if (window.Echo === undefined || header === null) {
        return;
    }

    document.addEventListener('submit', (event) => {
        const form = event.target.closest('[data-compass-sends-without-refresh]');

        if (form !== null) {
            event.preventDefault();

            sendWithoutRefresh(form, toastStack);
        }
    });

    window.Echo
        .private(header.getAttribute('data-compass-channel'))
        .listenToAll((eventName, eventData) => {
            if (eventData.toastHtml) {
                showToast(toastStack, eventData.toastHtml);
            }

            refreshLiveRegions(new Set([liveEventKind(eventName)]));
        });
}

refreshRelativeTimes();
setInterval(refreshRelativeTimes, relativeTimeRefreshInMilliseconds);

document.addEventListener('click', (event) => {
    const closeButton = event.target.closest('[data-compass-toast-close]');

    if (closeButton !== null) {
        closeButton.closest('[data-compass-toast]').remove();
    }
});

const toastStack = document.querySelector('[data-compass-toast-stack]');

if (toastStack !== null) {
    toastStack.querySelectorAll('[data-compass-toast]').forEach(closeLater);

    listen(toastStack);
}
