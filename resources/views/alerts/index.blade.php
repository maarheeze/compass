<x-compass::layouts.app>
    <x-slot:title>{{ __('compass::alert.recent') }}</x-slot:title>
    <x-compass::navigation />

    <main class="mx-auto max-w-7xl px-4 py-6 md:px-6 lg:px-8">
        <x-compass::page-columns>
            <div data-compass-live-region="alert-history" class="space-y-3">
                <x-compass::list>
                    <x-slot:icon>
                        <x-compass::icons.history />
                    </x-slot:icon>
                    <x-slot:title>{{ __('compass::alert.recent') }}</x-slot:title>
                    <x-slot:empty>{{ __('compass::alert.no_history') }}</x-slot:empty>
                    <x-slot:rows>
                        @foreach ($alertHistoryEntries as $alertHistoryEntry)
                            <x-compass::alert-history-entry-row :alert-history-entry="$alertHistoryEntry" />
                        @endforeach
                    </x-slot:rows>
                </x-compass::list>

                {{ $alertHistoryEntries->links('compass::pagination') }}
            </div>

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
