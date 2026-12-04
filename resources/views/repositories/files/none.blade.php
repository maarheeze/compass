<x-compass::layouts.app>
    <x-slot:title>{{ $repository->name }}</x-slot:title>
    <x-compass::navigation />

    <x-compass::repository-header :repository="$repository" />

    <main class="mx-auto max-w-7xl space-y-6 px-4 py-6 md:px-6 lg:px-8">
        <div class="rounded-md border border-border bg-canvas px-4 py-3 text-sm text-foreground-muted">{{ __('compass::repository.files_none') }}</div>
    </main>

    <x-compass::footer />
</x-compass::layouts.app>
