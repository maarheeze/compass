<x-compass::layouts.app>
    <x-slot:title>{{ __('compass::navigation.failed_jobs') }}</x-slot:title>
    <x-compass::navigation />

    <main class="mx-auto max-w-7xl px-4 py-6 md:px-6 lg:px-8">
        <div data-compass-live-region="failed-jobs" class="space-y-3">
            <x-compass::list>
                <x-slot:icon>
                    <x-compass::icons.alert />
                </x-slot:icon>
                <x-slot:title>{{ __('compass::failed-job.failed_jobs') }}</x-slot:title>
                <x-slot:empty>{{ __('compass::failed-job.none') }}</x-slot:empty>
                <x-slot:rows>
                    @foreach ($failedJobs as $failedJob)
                        <x-compass::failed-job-row :failed-job="$failedJob" />
                    @endforeach
                </x-slot:rows>
            </x-compass::list>

            {{ $failedJobs->links('compass::pagination') }}
        </div>
    </main>

    <x-compass::footer />
</x-compass::layouts.app>
