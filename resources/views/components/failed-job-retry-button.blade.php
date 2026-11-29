<form method="POST" action="{{ $retryUrl }}" data-compass-sends-without-refresh {{ $attributes }}>
    @csrf
    <x-compass::button>{{ __('compass::failed-job.retry') }}</x-compass::button>
</form>
