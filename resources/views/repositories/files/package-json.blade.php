<x-compass::repository-file-page :repository="$repository" :repository-file="$repositoryFile">
    @if ($npmProductionPackages->isNotEmpty())
        <x-compass::list>
            <x-slot:icon>
                <x-compass::icons.file-code />
            </x-slot:icon>
            <x-slot:title>{{ __('compass::npm.production') }}</x-slot:title>
            <x-slot:rows>
                @foreach ($npmProductionPackages as $package)
                    <x-compass::npm.package-row :package-name="$package->name">
                        <span class="font-mono">{{ $package->constraint }}</span>
                    </x-compass::npm.package-row>
                @endforeach
            </x-slot:rows>
        </x-compass::list>
    @endif

    @if ($npmDevelopmentPackages->isNotEmpty())
        <x-compass::list>
            <x-slot:icon>
                <x-compass::icons.file-code />
            </x-slot:icon>
            <x-slot:title>{{ __('compass::npm.development') }}</x-slot:title>
            <x-slot:rows>
                @foreach ($npmDevelopmentPackages as $package)
                    <x-compass::npm.package-row :package-name="$package->name">
                        <span class="font-mono">{{ $package->constraint }}</span>
                    </x-compass::npm.package-row>
                @endforeach
            </x-slot:rows>
        </x-compass::list>
    @endif
</x-compass::repository-file-page>
