<x-compass::layouts.app>
    <x-slot:title>{{ $packageName }}</x-slot:title>
    <x-compass::navigation />

    <main class="mx-auto max-w-7xl space-y-6 px-4 py-6 md:px-6 lg:px-8">
        <h1 class="text-lg font-semibold text-foreground">{{ $packageName }}</h1>

        <x-compass::npm.package-locks :locked-packages="$packageUsages->lockedPackages" />

        <section class="space-y-3">
            <x-compass::section-heading>
                <x-slot:icon>
                    <x-compass::icons.package />
                </x-slot:icon>
                {{ __('compass::npm-package.required_by') }}
            </x-compass::section-heading>

            @if ($packageUsages->namedPackages->isEmpty())
                <p class="text-sm text-foreground-muted">{{ __('compass::npm-package.no_requiring_repository') }}</p>
            @else
                <div class="overflow-hidden rounded-md border border-border bg-canvas">
                    <table class="w-full table-fixed text-left text-sm">
                        <tbody class="divide-y divide-border">
                            @foreach ($packageUsages->namedPackages as $namedPackage)
                                <x-compass::package-usage-row
                                    :repository="$namedPackage->packageJson->repository"
                                    :version="$namedPackage->constraint"
                                    :section="$namedPackage->section"
                                    :dependency-type="null" />
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </main>

    <x-compass::footer />
</x-compass::layouts.app>
