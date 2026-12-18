@props(['alert', 'liveUrl'])

<dl data-compass-live-region="alert-details" data-compass-live-url="{{ $liveUrl }}" data-compass-live-events="alerts" class="space-y-2">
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
