@props(['tabs'])

<nav data-compass-live-region="page-tabs" class="flex flex-wrap items-center gap-4 border-b border-border text-sm">
    <x-compass::tabs :tabs="$tabs" />
</nav>
