<x-compass::layouts.app>
    <x-slot:title>{{ __('compass::alert.recent') }}</x-slot:title>
    <x-compass::navigation />

    <main class="mx-auto max-w-7xl px-4 py-6 md:px-6 lg:px-8">
        <x-compass::page-columns>
            <x-compass::recent-alerts :alert-history-entries="$alertHistoryEntries" :live-url="$recentAlertsLiveUrl" />

            <x-slot:aside>
                @if ($subjectFilter !== null)
                    <x-compass::filter-section :filter="$subjectFilter" />
                @endif
                <x-compass::filter-section :filter="$entryTypesFilter" />
                <x-compass::filter-section :filter="$alertTypesFilter" />
            </x-slot:aside>
        </x-compass::page-columns>
    </main>

    <x-compass::footer />
</x-compass::layouts.app>
