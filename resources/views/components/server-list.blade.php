@props(['servers'])

<x-compass::list>
    <x-slot:icon>
        <x-compass::icons.server />
    </x-slot:icon>
    <x-slot:title>{{ __('compass::navigation.servers') }}</x-slot:title>
    <x-slot:empty>{{ __('compass::server.none') }}</x-slot:empty>
    <x-slot:rows>
        @foreach ($servers as $server)
            <x-compass::server-row :server="$server" />
        @endforeach
    </x-slot:rows>
</x-compass::list>
