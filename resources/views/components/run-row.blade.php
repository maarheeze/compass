@props(['run', 'failedJobsUrl'])

<tr>
    <td class="px-4 py-3">
        <div class="flex min-w-0 items-center gap-2">
            <span class="text-base font-semibold text-foreground">
                <x-compass::run-label :run="$run" />
            </span>
            <x-compass::run-status-badge :status="$run->status" />
        </div>
        <div class="mt-1 flex flex-wrap items-center gap-x-2 text-xs text-foreground-muted">
            <span>
                {{ __('compass::run.started') }}
                <x-compass::date-time :time="$run->created_at" />
            </span>
            @if ($run->finished_at !== null)
                <span>&middot;</span>
                <span>
                    {{ __('compass::run.ended') }}
                    <x-compass::date-time :time="$run->finished_at" />
                </span>
            @endif
            @if ($run->failed_job_count > 0)
                <span>&middot;</span>
                <a href="{{ $failedJobsUrl }}" class="text-accent hover:underline">{{ __('compass::run.failed_job_count', ['count' => $run->failed_job_count]) }}</a>
            @endif
        </div>
        @if ($run->results->isNotEmpty())
            <div class="group/results mt-1 text-xs">
                <label class="cursor-pointer text-accent hover:underline">
                    <input type="checkbox" class="sr-only" data-compass-collapsible-toggle="{{ $run->id }}">
                    {{ trans_choice('compass::run.result_count', $run->results->count()) }}
                </label>
                <ul class="mt-2 hidden space-y-1 group-has-checked/results:block">
                    @foreach ($run->results as $runResult)
                        <x-compass::run-result-row :run-result="$runResult" />
                    @endforeach
                </ul>
            </div>
        @endif
        @foreach ($run->failures as $runFailure)
            <p class="mt-1 text-xs text-red-700 dark:text-red-300">
                @foreach ($runFailure->messages as $message)
                    @unless ($loop->first)
                        &middot;
                    @endunless
                    {{ $message }}
                @endforeach
                @foreach ($runFailure->context as $contextValue)
                    &middot; {{ $contextValue }}
                @endforeach
            </p>
        @endforeach
    </td>
</tr>
