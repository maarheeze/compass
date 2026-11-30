<x-compass::subject-name :subject="$site">
    {{ $slot }}
    @if ($deploymentState->hasBadge())
        <x-compass::deployment-state-badge :deployment-state="$deploymentState" />
    @endif
    <x-compass::site-maintenance-mode-badge :site="$site" />
</x-compass::subject-name>
