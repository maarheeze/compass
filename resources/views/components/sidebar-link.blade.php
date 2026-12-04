@props(['url', 'isSelected', 'count'])

<li>
    <a
        href="{{ $url }}"
        @class([
            'flex items-center gap-2 rounded-md px-2 py-1 text-foreground hover:bg-accent-muted',
            'bg-accent-muted font-semibold' => $isSelected,
        ])>
        {{ $slot }}
        <span class="ml-auto text-xs text-foreground-muted">{{ $count }}</span>
    </a>
</li>
