<x-compass::layouts.app>
    <x-slot:title>{{ __('compass::navigation.runs') }}</x-slot:title>
    <x-compass::navigation />

    <main class="mx-auto max-w-7xl px-4 py-6 md:px-6 lg:px-8">
        <x-compass::page-columns>
            <x-compass::run-history :runs="$runs" :failed-jobs-url="$failedJobsUrl" :live-url="$runHistoryLiveUrl" />

            <x-slot:aside>
                <x-compass::filter-section :filter="$runTypesFilter" />
                <x-compass::sidebar-section :title="__('compass::run.scheduled_commands')">
                    @if ($scheduledCommands->isEmpty())
                        <p class="text-foreground-muted">{{ __('compass::run.no_scheduled_commands') }}</p>
                    @else
                        <ul class="space-y-3">
                            @foreach ($scheduledCommands as $scheduledCommand)
                                <x-compass::scheduled-command-row :scheduled-command="$scheduledCommand" />
                            @endforeach
                        </ul>
                    @endif
                </x-compass::sidebar-section>
            </x-slot:aside>
        </x-compass::page-columns>
    </main>

    <x-compass::footer />
</x-compass::layouts.app>
