<x-compass::layouts.app>
    <x-slot:title>{{ $server->name }}</x-slot:title>
    <x-compass::navigation />

    <x-compass::server-header :server="$server" />

    <main class="mx-auto max-w-7xl space-y-6 px-4 py-6 md:px-6 lg:px-8">
        <x-compass::page-columns>
            <div class="space-y-2">
                <x-compass::subject-alert-table :alerts="$alerts" data-compass-live-region="alerts" />
                <x-compass::recent-alerts-link :url="$recentAlertsUrl" />
            </div>

            <x-compass::alert-check-table :alert-checks="$alertChecks" />

            <x-slot:aside>
                <x-compass::sidebar-section :title="__('compass::server.about')">
                    <dl class="space-y-2">
                        <x-compass::fact :label="__('compass::server.operating_system')">
                            @if ($server->operating_system)
                                {{ $server->operating_system }}
                            @else
                                &mdash;
                            @endif
                        </x-compass::fact>
                        <x-compass::fact :label="__('compass::server.ip_address')">
                            @if ($server->ip_address)
                                {{ $server->ip_address }}
                            @else
                                &mdash;
                            @endif
                        </x-compass::fact>
                    </dl>
                </x-compass::sidebar-section>

                <x-compass::sidebar-section :title="__('compass::server.monitors')">
                    <div class="space-y-1 text-sm">
                        @foreach ($serverMonitors as $serverMonitor)
                            <div>
                                <x-compass::enum-label :labelled-enum="$serverMonitor->type" />
                                {{ $serverMonitor->operator->symbol() }} {{ $serverMonitor->threshold }}%
                                <span class="text-foreground-muted">&middot; <x-compass::enum-label :labelled-enum="$serverMonitor->state" /></span>
                            </div>
                        @endforeach
                        @foreach ($missingRequiredServerMonitors as $missingRequiredServerMonitor)
                            <div>
                                <x-compass::enum-label :labelled-enum="$missingRequiredServerMonitor->type" />
                                {{ $missingRequiredServerMonitor->operator->symbol() }} {{ $missingRequiredServerMonitor->threshold }}%
                                <span class="text-foreground-muted">&middot; {{ __('compass::server.monitors_missing') }}</span>
                            </div>
                        @endforeach
                        @if ($serverMonitors->isEmpty() && $missingRequiredServerMonitors->isEmpty())
                            <p>{{ __('compass::server.monitors_none') }}</p>
                        @endif
                    </div>
                    @if ($server->monitors_collected_at !== null)
                        <p class="text-xs text-foreground-muted">
                            {{ __('compass::server.monitors_checked') }}
                            <x-compass::time :time="$server->monitors_collected_at" />
                        </p>
                    @endif
                </x-compass::sidebar-section>
            </x-slot:aside>
        </x-compass::page-columns>
    </main>

    <x-compass::footer />
</x-compass::layouts.app>
