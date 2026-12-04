<x-compass::repository-file-page :repository="$repository" :repository-file="$repositoryFile">
    @if ($productionPackages->isNotEmpty())
        <x-compass::list>
            <x-slot:icon>
                <x-compass::icons.file-code />
            </x-slot:icon>
            <x-slot:title>{{ __('compass::composer.production') }}</x-slot:title>
            <x-slot:rows>
                @foreach ($productionPackages as $package)
                    <x-compass::composer.package-row :package-name="$package->name">
                        <span class="font-mono">{{ $package->constraint }}</span>
                    </x-compass::composer.package-row>
                @endforeach
            </x-slot:rows>
        </x-compass::list>
    @endif

    @if ($developmentPackages->isNotEmpty())
        <x-compass::list>
            <x-slot:icon>
                <x-compass::icons.file-code />
            </x-slot:icon>
            <x-slot:title>{{ __('compass::composer.development') }}</x-slot:title>
            <x-slot:rows>
                @foreach ($developmentPackages as $package)
                    <x-compass::composer.package-row :package-name="$package->name">
                        <span class="font-mono">{{ $package->constraint }}</span>
                    </x-compass::composer.package-row>
                @endforeach
            </x-slot:rows>
        </x-compass::list>
    @endif
</x-compass::repository-file-page>
