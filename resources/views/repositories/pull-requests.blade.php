<x-compass::layouts.app>
    <x-slot:title>{{ $repository->name }}</x-slot:title>
    <x-compass::navigation />

    <x-compass::repository-header :repository="$repository" />

    <main class="mx-auto max-w-7xl space-y-6 px-4 py-6 md:px-6 lg:px-8">
        <x-compass::pull-request-list :pull-requests="$pullRequests" />
    </main>

    <x-compass::footer />
</x-compass::layouts.app>
