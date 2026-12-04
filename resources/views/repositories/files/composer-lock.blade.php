<x-compass::repository-file-page :repository="$repository" :repository-file="$repositoryFile">
    <x-compass::list>
        <x-slot:icon>
            <x-compass::icons.file-code />
        </x-slot:icon>
        <x-slot:title>composer.lock</x-slot:title>
        <x-slot:rows>
            @foreach ($lockedPackages as $package)
                <x-compass::composer.package-row :package-name="$package->name">
                    <span class="font-mono">{{ $package->version }}</span>
                    <span>&middot;</span>
                    <span class="lowercase">
                        <x-compass::enum-label :labelled-enum="$package->section" />
                    </span>
                </x-compass::composer.package-row>
            @endforeach
        </x-slot:rows>
    </x-compass::list>
</x-compass::repository-file-page>
