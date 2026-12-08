<x-compass::layouts.app>
    <x-slot:title>{{ $repository->name }}</x-slot:title>
    <x-compass::navigation />

    <x-compass::repository-header :repository="$repository" />

    <main class="mx-auto max-w-7xl space-y-6 px-4 py-6 md:px-6 lg:px-8">
        <x-compass::page-columns>
            <div class="space-y-2">
                <x-compass::subject-alert-table :alerts="$alerts" data-compass-live-region="alerts" />
                <x-compass::recent-alerts-link :url="$recentAlertsUrl" />
            </div>

            <x-compass::alert-check-table :alert-checks="$alertChecks" />

            <x-slot:aside>
                <x-compass::sidebar-section :title="__('compass::repository.about')">
                    <dl class="space-y-2">
                        <x-compass::fact :label="__('compass::repository.kind')">
                            <x-compass::enum-label :labelled-enum="$kind" />
                        </x-compass::fact>
                        <x-compass::fact :label="__('compass::repository.visibility')">
                            <x-compass::enum-label :labelled-enum="$repository->visibility" />
                        </x-compass::fact>
                        <x-compass::fact :label="__('compass::repository.default_branch')">{{ $repository->default_branch }}</x-compass::fact>
                        @if ($repository->composerJson?->php_constraint)
                            <x-compass::fact :label="__('compass::repository.php')">{{ $repository->composerJson->php_constraint }}</x-compass::fact>
                        @endif
                        <x-compass::fact :label="__('compass::repository.dependabot_security_updates')">
                            @if ($repository->dependabot_security_updates_state === null)
                                {{ __('compass::repository.unknown') }}
                            @else
                                <x-compass::enum-label :labelled-enum="$repository->dependabot_security_updates_state" />
                                @if ($repository->dependabot_security_updates_collected_at !== null)
                                    <span class="text-foreground-muted">&middot; <x-compass::time :time="$repository->dependabot_security_updates_collected_at" /></span>
                                @endif
                            @endif
                        </x-compass::fact>
                    </dl>
                </x-compass::sidebar-section>

                <p class="text-xs text-foreground-muted">
                    {{ __('compass::repository.collected') }}
                    <x-compass::time :time="$repository->collected_at" />
                </p>
            </x-slot:aside>
        </x-compass::page-columns>
    </main>

    <x-compass::footer />
</x-compass::layouts.app>
