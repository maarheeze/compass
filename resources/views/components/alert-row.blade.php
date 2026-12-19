<tr data-compass-action-row data-compass-action-row-url="{{ $liveUrl }}" class="group relative isolate focus-within:z-10 hover:z-10 aria-busy:opacity-50">
    <td class="px-4 py-2">
        <div class="text-xs text-foreground-muted">
            <x-compass::alert-subject-link :alert-subject="$alert->subject" class="relative" />
        </div>
        <a
            href="{{ $url }}"
            class="text-sm text-foreground before:absolute before:inset-0 before:-z-10 after:absolute after:inset-0 group-last:before:rounded-b-md group-focus-within:before:bg-accent-muted group-focus-within:before:shadow-[inset_2px_0_0_var(--color-accent)] group-hover:before:bg-accent-muted group-hover:before:shadow-[inset_2px_0_0_var(--color-accent)]">
            <x-compass::alert-type-label :identifier="$alert->alert_type_identifier" />
        </a>
    </td>
    <td class="w-28 px-4 py-2">
        <x-compass::alert-level-badge :identifier="$alert->alert_type_identifier" />
    </td>
    <td class="w-28 px-4 py-2">
        <x-compass::alert-state-badge :alert="$alert" />
    </td>
    <td class="w-10 py-2 pl-4 pr-0">
        @if ($alert->assignee)
            <x-compass::avatar
                :name="$alert->assignee->nickname"
                :image-url="$alert->assignee->avatar_url"
                :url="null"
                class="size-6"
            />
        @endif
    </td>
    <td class="w-9 py-2 pl-4 pr-0">
        @if ($alert->is_muted)
            <span
                title="{{ __('compass::alert.muted') }}"
                aria-label="{{ __('compass::alert.muted') }}"
                class="flex text-foreground-muted">
                <x-compass::icons.bell-slash class="size-5" />
            </span>
        @endif
    </td>
    <td class="relative w-40 px-4 py-2 text-right text-xs text-foreground-muted">
        @isset($actions)
            <span class="group-focus-within:invisible group-hover:invisible">
                <x-compass::relative-time :time="$stateSince()" />
            </span>
            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center gap-2 pr-2 opacity-0 group-focus-within:pointer-events-auto group-focus-within:opacity-100 group-hover:pointer-events-auto group-hover:opacity-100">
                {{ $actions }}
            </div>
        @else
            <x-compass::relative-time :time="$stateSince()" />
        @endisset
    </td>
</tr>
