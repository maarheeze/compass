<x-compass::fact :label="__('compass::site.latest_deployment')">
    <x-compass::enum-label :labelled-enum="$latestDeployment->status" />
    <span class="text-foreground-muted">&middot; <x-compass::time :time="$latestDeployment->time()" /></span>
    @if ($undeployedCommitsUrl !== null)
        <div>
            <x-compass::source-link :source-url="$undeployedCommitsUrl" class="text-accent hover:underline">{{ __('compass::site.undeployed_commits') }} ↗</x-compass::source-link>
        </div>
    @endif
</x-compass::fact>
