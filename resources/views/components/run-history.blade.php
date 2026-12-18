@props(['runs', 'failedJobsUrl', 'liveUrl'])

<div data-compass-live-region="runs" data-compass-live-url="{{ $liveUrl }}" data-compass-live-events="runs" class="space-y-3">
    <x-compass::list>
        <x-slot:icon>
            <x-compass::icons.history />
        </x-slot:icon>
        <x-slot:title>{{ __('compass::run.history') }}</x-slot:title>
        <x-slot:empty>{{ __('compass::run.none') }}</x-slot:empty>
        <x-slot:rows>
            @foreach ($runs as $run)
                <x-compass::run-row :run="$run" :failed-jobs-url="$failedJobsUrl" />
            @endforeach
        </x-slot:rows>
    </x-compass::list>

    {{ $runs->links('compass::pagination') }}
</div>
