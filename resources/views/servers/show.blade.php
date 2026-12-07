<x-compass::layouts.app>
    <x-slot:title>{{ $server->name }}</x-slot:title>
    <x-compass::navigation />

    <div class="mx-auto max-w-7xl px-4 pt-6 md:px-6 lg:px-8">
        <h1 class="text-lg font-semibold text-foreground">{{ $server->name }}</h1>
    </div>

    <main class="mx-auto max-w-7xl space-y-6 px-4 py-6 md:px-6 lg:px-8">
        <x-compass::page-columns>
            <div class="space-y-2">
                <x-compass::subject-alert-table :alerts="$alerts" data-compass-live-region="alerts" />
                <x-compass::recent-alerts-link :url="$recentAlertsUrl" />
            </div>

            <x-compass::alert-check-table :alert-checks="$alertChecks" />

            <x-compass::site-list :sites="$sites" />

            <x-slot:aside>
                <x-compass::sidebar-section :title="__('compass::server.about')">
                    <dl class="space-y-2">
                        <x-compass::fact :label="__('compass::server.ip_address')">
                            @if ($server->ip_address)
                                {{ $server->ip_address }}
                            @else
                                &mdash;
                            @endif
                        </x-compass::fact>
                    </dl>
                </x-compass::sidebar-section>
            </x-slot:aside>
        </x-compass::page-columns>
    </main>

    <x-compass::footer />
</x-compass::layouts.app>
