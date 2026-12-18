@props(['site', 'clientCheck', 'liveUrl'])

<div data-compass-live-region="site-reports" data-compass-live-url="{{ $liveUrl }}" data-compass-live-events="runs" class="space-y-3">
    @if ($clientCheck === $clientCheck::DISABLED)
        <dl>
            <x-compass::fact :label="__('compass::site-client-settings.check')">
                <x-compass::enum-label :labelled-enum="$clientCheck" />
            </x-compass::fact>
        </dl>
    @elseif ($site->report !== null)
        <x-compass::site-report-details :site-report="$site->report" />
    @else
        <p>{{ __('compass::site-report.not_checked') }}</p>
    @endif
</div>
