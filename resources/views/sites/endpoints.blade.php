<x-compass::layouts.app>
    <x-slot:title>{{ $site->name }}</x-slot:title>
    <x-compass::navigation />

    <x-compass::site-header :site="$site" />

    <main class="mx-auto max-w-7xl space-y-6 px-4 py-6 md:px-6 lg:px-8">
        <x-compass::site-endpoint-table
            :site="$site"
            :reported-site-endpoints="$reportedSiteEndpoints"
            :inactive-site-endpoint-checks="$inactiveSiteEndpointChecks" />
    </main>

    <x-compass::footer />
</x-compass::layouts.app>
