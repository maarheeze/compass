<x-compass::list :attributes="$attributes">
    <x-slot:icon>
        <x-compass::icons.alert />
    </x-slot:icon>
    <x-slot:title>{{ __('compass::alert.alerts') }}</x-slot:title>
    <x-slot:empty>{{ __('compass::alert.none') }}</x-slot:empty>
    <x-slot:rows>
        @foreach ($alerts as $alert)
            <x-compass::alert-row :alert="$alert" :alert-row-target="$alertRowTarget">
                <x-slot:actions>
                    <x-compass::alert-row-actions :alert="$alert" :alert-row-target="$alertRowTarget" />
                </x-slot:actions>
            </x-compass::alert-row>
        @endforeach
    </x-slot:rows>
</x-compass::list>
