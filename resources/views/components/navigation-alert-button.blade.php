<div data-compass-live-region="alert-button" data-compass-live-url="{{ $liveUrl }}" data-compass-live-events="alerts" class="contents">
    @if ($alertLevelCounts->isNotEmpty())
        <a
            href="{{ $dashboardUrl }}"
            title="{{ __('compass::navigation.alerts_found') }}"
            class="flex items-center gap-2">
            @foreach ($alertLevelCounts as $alertLevelCount)
                <x-compass::alert-level-count-badge :alert-level-count="$alertLevelCount" />
            @endforeach
        </a>
    @elseif ($hasAlerts)
        <a
            href="{{ $dashboardUrl }}"
            title="{{ __('compass::navigation.all_alerts_muted') }}"
            aria-label="{{ __('compass::navigation.all_alerts_muted') }}"
            class="rounded-md border border-border bg-canvas-subtle px-3 py-1.5 text-sm text-foreground-muted hover:bg-border/30">
            <x-compass::icons.alert />
        </a>
    @endif
</div>
