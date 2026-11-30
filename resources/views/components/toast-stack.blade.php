<div data-compass-toast-stack class="pointer-events-none fixed top-4 right-0 z-50 flex w-full max-w-sm flex-col gap-2 px-4">
    @if ($confirmedEntryType !== null)
        <x-compass::toast type="neutral">
            <x-compass::enum-label :labelled-enum="$confirmedEntryType" />
        </x-compass::toast>
    @endif
    @foreach ($runningRuns as $runningRun)
        <x-compass::run-toast :run="$runningRun" />
    @endforeach
</div>
<template data-compass-action-failed-toast>
    <x-compass::toast type="danger">{{ __('compass::toast.action_failed') }}</x-compass::toast>
</template>
