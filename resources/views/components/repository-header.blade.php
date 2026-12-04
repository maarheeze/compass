@props(['repository'])

<div class="mx-auto max-w-7xl space-y-4 px-4 pt-6 md:px-6 lg:px-8">
    <x-compass::repository-missing-notice :repository="$repository" />

    <div class="flex items-center gap-2">
        <x-compass::repository-title :repository="$repository">
            <h1 class="text-lg font-semibold text-foreground">{{ $repository->name }}</h1>
        </x-compass::repository-title>
        <x-compass::source-page-link :source-url="$repository->source_url" class="ml-auto" />
    </div>

    <x-compass::repository-tabs :repository="$repository" />
</div>
