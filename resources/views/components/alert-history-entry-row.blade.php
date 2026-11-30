<tr>
    <td class="px-4 py-3">
        <div class="flex min-w-0 items-center gap-2">
            <span class="text-base font-semibold text-foreground">
                <x-compass::enum-label :labelled-enum="$alertHistoryEntry->type" />
            </span>
            <a href="{{ $alertUrl }}" class="text-sm text-accent hover:underline">
                <x-compass::alert-type-label :identifier="$alertHistoryEntry->alert->alert_type_identifier" />
            </a>
        </div>
        <div class="mt-1 flex flex-wrap items-center gap-x-2 text-xs text-foreground-muted">
            <x-compass::alert-subject-link :alert-subject="$alertHistoryEntry->alert->subject" />
            <span>&middot;</span>
            <x-compass::date-time :time="$alertHistoryEntry->occurred_at" />
        </div>
    </td>
    <td class="w-16 px-4 py-3">
        @if ($alertHistoryEntry->user)
            <x-compass::avatar
                :name="$alertHistoryEntry->user->nickname"
                :image-url="$alertHistoryEntry->user->avatar_url"
                :url="null"
                class="ml-auto block size-5"
            />
        @endif
    </td>
</tr>
