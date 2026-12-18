<x-compass::layouts.app>
    <x-slot:title>{{ __('compass::navigation.failed_jobs') }}</x-slot:title>
    <x-compass::navigation />

    <main class="mx-auto max-w-7xl px-4 py-6 md:px-6 lg:px-8">
        <x-compass::failed-job-list :failed-jobs="$failedJobs" :live-url="$failedJobListLiveUrl" />
    </main>

    <x-compass::footer />
</x-compass::layouts.app>
