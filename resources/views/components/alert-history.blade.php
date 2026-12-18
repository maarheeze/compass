@props(['historyEntries', 'liveUrl'])

<div data-compass-live-region="alert-history" data-compass-live-url="{{ $liveUrl }}" data-compass-live-events="alerts" class="overflow-hidden rounded-md border border-border bg-canvas">
    <table class="w-full table-fixed text-left text-sm">
        <tbody class="divide-y divide-border">
            @foreach ($historyEntries as $historyEntry)
                <tr>
                    <td class="px-4 py-3">
                        <span class="text-base font-semibold text-foreground">
                            <x-compass::enum-label :labelled-enum="$historyEntry->type" />
                        </span>
                        @if ($historyEntry->reason !== null)
                            <span class="text-sm text-foreground-muted">
                                <x-compass::alert-reason-label :alert-reason="$historyEntry->reason" />
                            </span>
                        @endif
                        <div class="mt-1 text-xs text-foreground-muted">
                            <x-compass::date-time :time="$historyEntry->occurred_at" />
                        </div>
                    </td>
                    <td class="w-16 px-4 py-3">
                        @if ($historyEntry->user)
                            <x-compass::avatar
                                :name="$historyEntry->user->nickname"
                                :image-url="$historyEntry->user->avatar_url"
                                :url="null"
                                class="ml-auto block size-5"
                            />
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
