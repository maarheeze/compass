@props(['tabs', 'liveUrl'])

<nav data-compass-live-region="page-tabs" data-compass-live-url="{{ $liveUrl }}" data-compass-live-events="alerts runs" class="flex flex-wrap items-center gap-4 border-b border-border text-sm">
    <x-compass::tabs :tabs="$tabs" />
</nav>
