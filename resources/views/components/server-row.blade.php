<tr>
    <td class="px-4 py-3">
        <a href="{{ $url }}" class="truncate text-base font-semibold text-foreground hover:text-accent">{{ $server->name }}</a>
        <div class="mt-1 flex flex-wrap items-center gap-x-2 text-xs text-foreground-muted">
            @if ($server->operating_system)
                <span>{{ $server->operating_system }}</span>
                <span>&middot;</span>
            @endif
            @if ($server->ip_address)
                <span>{{ $server->ip_address }}</span>
                <span>&middot;</span>
            @endif
            <span>{{ trans_choice('compass::server.site_count', $server->sites_count) }}</span>
        </div>
    </td>
</tr>
