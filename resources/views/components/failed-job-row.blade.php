@props(['failedJob'])

<tr data-compass-action-row>
    <td class="px-4 py-3">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="break-all font-semibold text-foreground">{{ $failedJob->className }}</p>
                <p class="mt-1 text-xs text-foreground-muted">
                    {{ __('compass::failed-job.failed') }}
                    <x-compass::date-time :time="$failedJob->failedAt" />
                </p>
            </div>
            <div class="flex items-center gap-2">
                <x-compass::failed-job-retry-button :failed-job="$failedJob" />
                <x-compass::failed-job-delete-button :failed-job="$failedJob" />
            </div>
        </div>
        <p class="mt-1 break-all text-xs text-red-700 dark:text-red-300">{{ $failedJob->error }}</p>
        @if ($failedJob->stackTrace !== '')
            <div class="group/stack-trace mt-1 text-xs">
                <label class="cursor-pointer text-accent hover:underline">
                    <input type="checkbox" class="sr-only" data-compass-collapsible-toggle="{{ $failedJob->id }}">
                    {{ __('compass::failed-job.stack_trace') }}
                </label>
                <pre class="mt-2 hidden overflow-x-auto whitespace-pre text-foreground-muted group-has-checked/stack-trace:block">{{ $failedJob->stackTrace }}</pre>
            </div>
        @endif
    </td>
</tr>
