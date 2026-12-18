<div class="flex min-w-0 items-center gap-2">
    {{ $slot }}
    @if ($missingState->hasBadge())
        <x-compass::missing-label :missing-state="$missingState" />
    @endif
</div>
