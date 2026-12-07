@props(['server'])

<div class="mx-auto max-w-7xl space-y-4 px-4 pt-6 md:px-6 lg:px-8">
    <h1 class="text-lg font-semibold text-foreground">{{ $server->name }}</h1>

    <x-compass::server-tabs :server="$server" />
</div>
