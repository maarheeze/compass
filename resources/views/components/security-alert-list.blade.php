@props(['securityAlerts'])

<x-compass::list>
    <x-slot:icon>
        <x-compass::icons.alert />
    </x-slot:icon>
    <x-slot:title>{{ __('compass::navigation.security_alerts') }}</x-slot:title>
    <x-slot:empty>{{ __('compass::security-alert.none') }}</x-slot:empty>
    <x-slot:rows>
        @foreach ($securityAlerts as $securityAlert)
            <x-compass::security-alert-row :security-alert="$securityAlert" />
        @endforeach
    </x-slot:rows>
</x-compass::list>
