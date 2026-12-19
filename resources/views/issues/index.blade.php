<x-compass::layouts.app>
    <x-slot:title>{{ __('compass::navigation.issues') }}</x-slot:title>
    <x-compass::navigation />

    <main class="mx-auto max-w-7xl px-4 py-6 md:px-6 lg:px-8">
        <x-compass::page-columns>
            <div class="space-y-3">
                <x-compass::issue-list :issues="$issues" />

                {{ $issues->links('compass::pagination') }}
            </div>

            <x-slot:aside>
                <x-compass::filter-section :filter="$assigneesFilter" />
                <x-compass::filter-section :filter="$issueTypesFilter" />
                <x-compass::filter-section :filter="$issuePrioritiesFilter" />
                <x-compass::filter-section :filter="$repositoriesFilter" />
            </x-slot:aside>
        </x-compass::page-columns>
    </main>

    <x-compass::footer />
</x-compass::layouts.app>
