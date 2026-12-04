@props(['repository', 'repositoryFile'])

<x-compass::layouts.app>
    <x-slot:title>{{ $repository->name }}</x-slot:title>
    <x-compass::navigation />

    <x-compass::repository-header :repository="$repository" />

    <main class="mx-auto max-w-7xl space-y-6 px-4 py-6 md:px-6 lg:px-8">
        <x-compass::page-columns>
            {{ $slot }}

            <x-slot:aside>
                <x-compass::repository-file-tabs :repository="$repository" :repository-file="$repositoryFile" />
            </x-slot:aside>
        </x-compass::page-columns>
    </main>

    <x-compass::footer />
</x-compass::layouts.app>
