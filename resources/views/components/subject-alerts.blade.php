@props(['alerts', 'liveUrl'])

<x-compass::subject-alert-table :alerts="$alerts" data-compass-live-region="alerts" data-compass-live-url="{{ $liveUrl }}" data-compass-live-events="alerts" />
