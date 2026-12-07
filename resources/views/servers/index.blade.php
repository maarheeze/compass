<x-compass::layouts.app>
    <x-slot:title>{{ __('compass::navigation.servers') }}</x-slot:title>
    <x-compass::navigation />

    <main class="mx-auto max-w-7xl px-4 py-6 md:px-6 lg:px-8">
        <div class="space-y-3">
            <x-compass::server-list :servers="$servers" />

            {{ $servers->links('compass::pagination') }}
        </div>
    </main>

    <x-compass::footer />
</x-compass::layouts.app>
