<x-compass::layouts.app>
    <x-slot:title>
        <x-compass::alert-subject-name :alert-subject="$alert->subject" />
    </x-slot:title>
    <x-compass::navigation />

    <main class="mx-auto max-w-7xl space-y-6 px-4 py-6 md:px-6 lg:px-8">
        <div class="flex items-start gap-3">
            <div class="space-y-1">
                <x-compass::alert-subject-breadcrumb :alert-subject="$alert->subject" />
                <div class="flex items-center gap-2">
                    <h1 class="text-lg font-semibold text-foreground">
                        <x-compass::alert-type-label :identifier="$alert->alert_type_identifier" />
                    </h1>
                    <x-compass::alert-level-badge :identifier="$alert->alert_type_identifier" />
                </div>
            </div>
            <div class="ml-auto space-y-1">
                <div class="flex justify-end gap-2">
                    <x-compass::alert-provider-page-link :alert="$alert" />
                    <x-compass::alert-assign-button :alert="$alert">
                        <x-compass::button>{{ __('compass::alert.assign_to_me') }}</x-compass::button>
                    </x-compass::alert-assign-button>
                    <x-compass::alert-unassign-button :alert="$alert">
                        <x-compass::button>{{ __('compass::alert.unassign') }}</x-compass::button>
                    </x-compass::alert-unassign-button>
                    <x-compass::alert-mute-button :alert="$alert">
                        <x-compass::button>{{ __('compass::alert.mute') }}</x-compass::button>
                    </x-compass::alert-mute-button>
                    <x-compass::alert-unmute-button :alert="$alert">
                        <x-compass::button>{{ __('compass::alert.unmute') }}</x-compass::button>
                    </x-compass::alert-unmute-button>
                    <x-compass::alert-mark-done-button :alert="$alert">
                        <x-compass::button>{{ __('compass::alert.mark_done') }}</x-compass::button>
                    </x-compass::alert-mark-done-button>
                    <x-compass::alert-reopen-button :alert="$alert">
                        <x-compass::button>{{ __('compass::alert.reopen') }}</x-compass::button>
                    </x-compass::alert-reopen-button>
                </div>
                @error('alert')
                    <p class="text-right text-xs text-red-700 dark:text-red-300">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <x-compass::page-columns>
            @if ($alert->reason !== null)
                <p class="text-sm text-foreground">
                    <span class="text-foreground-muted">{{ __('compass::alert.reason') }}:</span>
                    <x-compass::alert-reason-label :alert-reason="$alert->reason" />
                </p>
            @endif
            <x-compass::alert-explanation :identifier="$alert->alert_type_identifier" />

            <section class="space-y-3">
                <x-compass::section-heading>
                    <x-slot:icon>
                        <x-compass::icons.history />
                    </x-slot:icon>
                    {{ __('compass::alert.history') }}
                </x-compass::section-heading>
                <div data-compass-live-region="alert-history" class="overflow-hidden rounded-md border border-border bg-canvas">
                    <table class="w-full table-fixed text-left text-sm">
                        <tbody class="divide-y divide-border">
                            @foreach ($historyEntries as $historyEntry)
                                <tr>
                                    <td class="px-4 py-3">
                                        <span class="text-base font-semibold text-foreground">
                                            <x-compass::enum-label :labelled-enum="$historyEntry->type" />
                                        </span>
                                        @if ($historyEntry->reason !== null)
                                            <span class="text-sm text-foreground-muted">
                                                <x-compass::alert-reason-label :alert-reason="$historyEntry->reason" />
                                            </span>
                                        @endif
                                        <div class="mt-1 text-xs text-foreground-muted">
                                            <x-compass::date-time :time="$historyEntry->occurred_at" />
                                        </div>
                                    </td>
                                    <td class="w-16 px-4 py-3">
                                        @if ($historyEntry->user)
                                            <x-compass::avatar
                                                :name="$historyEntry->user->nickname"
                                                :image-url="$historyEntry->user->avatar_url"
                                                :url="null"
                                                class="ml-auto block size-5"
                                            />
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <x-slot:aside>
                <x-compass::sidebar-section :title="__('compass::alert.about')">
                    <dl data-compass-live-region="alert-details" class="space-y-2">
                        <x-compass::fact :label="__('compass::alert.condition')">
                            <x-compass::enum-label :labelled-enum="$alert->condition" />
                        </x-compass::fact>
                        <x-compass::fact :label="__('compass::alert.open_since')">
                            <x-compass::date-time :time="$alert->created_at" />
                        </x-compass::fact>
                        <x-compass::fact :label="__('compass::alert.status')">
                            <x-compass::enum-label :labelled-enum="$alert->status" />
                        </x-compass::fact>
                        <x-compass::fact :label="__('compass::alert.assigned_to')">
                            @if ($alert->assignee)
                                <x-compass::avatar
                                    :name="$alert->assignee->nickname"
                                    :image-url="$alert->assignee->avatar_url"
                                    :url="null"
                                    class="size-5"
                                />
                            @else
                                {{ __('compass::assignee.unassigned') }}
                            @endif
                        </x-compass::fact>
                    </dl>
                </x-compass::sidebar-section>
            </x-slot:aside>
        </x-compass::page-columns>
    </main>

    <x-compass::footer />
</x-compass::layouts.app>
