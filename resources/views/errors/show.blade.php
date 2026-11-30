<x-compass::layouts.plain>
    <x-slot:title>{{ $heading }}</x-slot:title>
    <div class="space-y-1">
        <p class="text-sm text-foreground-muted">{{ $statusCode }}</p>
        <h1 class="text-lg font-semibold text-foreground">{{ $heading }}</h1>
        <p class="text-sm text-foreground-muted">{{ $explanation }}</p>
    </div>
    <x-compass::link-button
        href="{{ $dashboardUrl }}"
        class="inline-block">
        {{ __('compass::error.back_to_dashboard') }}
    </x-compass::link-button>
</x-compass::layouts.plain>
