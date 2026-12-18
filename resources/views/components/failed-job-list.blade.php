@props(['failedJobs', 'liveUrl'])

<div data-compass-live-region="failed-jobs" data-compass-live-url="{{ $liveUrl }}" data-compass-live-events="runs" class="space-y-3">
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
