@props(['site'])

<div class="mx-auto max-w-7xl space-y-4 px-4 pt-6 md:px-6 lg:px-8">
    <x-compass::site-missing-notice :site="$site" />

    <div class="flex items-center gap-2">
        <x-compass::site-title :site="$site">
            <h1 class="text-lg font-semibold text-foreground">{{ $site->name }}</h1>
        </x-compass::site-title>
        <div class="ml-auto flex items-center gap-2">
            <x-compass::link-button href="{{ $site->url }}" title="{{ $site->url }}" target="_blank" rel="noopener">{{ __('compass::site.open') }}</x-compass::link-button>
            <x-compass::source-page-link :source-url="$site->source_url" />
            <x-compass::site-inspect-button :site="$site" />
        </div>
    </div>

    <x-compass::site-tabs :site="$site" />
</div>
