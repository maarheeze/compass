@props(['securityAlert'])

<tr>
    <td class="px-4 py-3">
        <div class="flex gap-2">
            <x-compass::icons.alert class="mt-1 size-4 shrink-0 text-foreground-muted" />
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <x-compass::source-link :source-url="$securityAlert->source_url" class="text-base font-semibold text-foreground">{{ $securityAlert->summary }}</x-compass::source-link>
                    <x-compass::security-alert-severity-badge :severity="$securityAlert->severity" />
                </div>
                <div class="mt-0.5 text-xs text-foreground-muted">
                    {{ $securityAlert->external_reference }}
                    ·
                    {{ $securityAlert->ecosystem }}
                    {{ $securityAlert->package_name }}
                    ·
                    {{ __('compass::security-alert.opened') }}
                    <x-compass::time :time="$securityAlert->opened_at" />
                </div>
            </div>
        </div>
    </td>
</tr>
