<x-compass::layouts.app>
    <x-slot:title>{{ $site->name }}</x-slot:title>
    <x-compass::navigation />

    <x-compass::site-header :site="$site" />

    <main class="mx-auto max-w-7xl space-y-6 px-4 py-6 md:px-6 lg:px-8">
        <p class="text-sm text-foreground-muted">{{ __('compass::site-client-settings.settings_explanation') }}</p>

        <x-compass::site-client-settings-form :site="$site" :path="$path" :check="$check" :key="$key" />
    </main>

    <x-compass::footer />
</x-compass::layouts.app>
