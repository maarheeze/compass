@props(['alertHistoryEntries', 'liveUrl'])

<div data-compass-live-region="alert-history" data-compass-live-url="{{ $liveUrl }}" data-compass-live-events="alerts" class="space-y-3">
    <x-compass::list>
        <x-slot:icon>
            <x-compass::icons.history />
        </x-slot:icon>
        <x-slot:title>{{ __('compass::alert.recent') }}</x-slot:title>
        <x-slot:empty>{{ __('compass::alert.no_history') }}</x-slot:empty>
        <x-slot:rows>
            @foreach ($alertHistoryEntries as $alertHistoryEntry)
                <x-compass::alert-history-entry-row :alert-history-entry="$alertHistoryEntry" />
            @endforeach
        </x-slot:rows>
    </x-compass::list>

    {{ $alertHistoryEntries->links('compass::pagination') }}
</div>
