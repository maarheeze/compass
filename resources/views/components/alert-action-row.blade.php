@props(['alert', 'alertRowTarget'])

<x-compass::alert-row :alert="$alert" :alert-row-target="$alertRowTarget">
    <x-slot:actions>
        <x-compass::alert-row-actions :alert="$alert" />
    </x-slot:actions>
</x-compass::alert-row>
