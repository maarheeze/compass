<x-compass::list :attributes="$attributes">
    <x-slot:icon>
        <x-compass::icons.check-circle />
    </x-slot:icon>
    <x-slot:title>{{ __('compass::alert-check.checks') }}</x-slot:title>
    <x-slot:empty>{{ __('compass::alert-check.none') }}</x-slot:empty>
    <x-slot:rows>
        @foreach ($failingAlertChecks as $failingAlertCheck)
            <x-compass::alert-check-row :alert-check="$failingAlertCheck" />
        @endforeach
        @foreach ($notFailingAlertChecks as $notFailingAlertCheck)
            <x-compass::alert-check-row :alert-check="$notFailingAlertCheck" />
        @endforeach
    </x-slot:rows>
</x-compass::list>
