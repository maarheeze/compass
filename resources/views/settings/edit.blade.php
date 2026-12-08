<x-compass::layouts.app>
    <x-slot:title>{{ __('compass::settings.settings') }}</x-slot:title>
    <x-compass::navigation />

    <main class="mx-auto max-w-7xl space-y-6 px-4 py-6 md:px-6 lg:px-8">
        <div class="space-y-1">
            <h1 class="text-lg font-semibold text-foreground">{{ __('compass::settings.notifications') }}</h1>
            <p class="text-sm text-foreground-muted">{{ __('compass::settings.notifications_explanation') }}</p>
        </div>

        <form method="POST" action="{{ $updateUrl }}" class="space-y-6">
            @csrf
            @method('PATCH')

            @error('notification_channels*')
                <p class="rounded-md border border-red-600/30 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-400/30 dark:bg-red-400/10 dark:text-red-300">{{ __('compass::settings.notifications_refused') }}</p>
            @enderror

            <section class="overflow-hidden rounded-md border border-border bg-canvas text-sm">
                <table class="w-full">
                    <thead class="border-b border-border bg-canvas-subtle">
                        <tr>
                            <th class="px-4 py-2"></th>
                            @foreach ($notificationChannels as $notificationChannel)
                                <th class="w-24 px-4 py-2 text-center font-semibold text-foreground">
                                    <x-compass::enum-label :labelled-enum="$notificationChannel" />
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr>
                            <th class="px-4 py-2 text-left font-normal text-foreground">
                                <x-compass::notification-level-label :alert-level="null" />
                            </th>
                            @foreach ($notificationChannels as $notificationChannel)
                                <td class="px-4 py-2">
                                    <x-compass::notification-level-radio
                                        :notification-channel="$notificationChannel"
                                        :alert-level="null"
                                        :notification-subscriptions="$notificationSubscriptions" />
                                </td>
                            @endforeach
                        </tr>
                        @foreach ($alertLevels as $alertLevel)
                            <tr>
                                <th class="px-4 py-2 text-left font-normal text-foreground">
                                    <x-compass::notification-level-label :alert-level="$alertLevel" />
                                </th>
                                @foreach ($notificationChannels as $notificationChannel)
                                    <td class="px-4 py-2">
                                        <x-compass::notification-level-radio
                                            :notification-channel="$notificationChannel"
                                            :alert-level="$alertLevel"
                                            :notification-subscriptions="$notificationSubscriptions" />
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>

            <x-compass::primary-button>{{ __('compass::settings.save') }}</x-compass::primary-button>
        </form>
    </main>

    <x-compass::footer />
</x-compass::layouts.app>
